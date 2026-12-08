<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Nghiệp vụ đơn hàng.
 *
 *  COD   : Đặt hàng -> trừ kho + tính lượt voucher -> gửi email xác nhận.
 *          Thanh toán (payment_status = 1) khi shop xác nhận đã giao hàng.
 *  VNPAY : Đặt hàng (chờ thanh toán, chưa trừ kho, chưa gửi mail) -> chuyển sang VNPAY
 *          -> VNPAY trả về thành công + chữ ký hợp lệ -> đánh dấu đã thanh toán,
 *             trừ kho, tính lượt voucher, gửi email xác nhận thanh toán.
 *          -> Thất bại / hủy: đơn ở trạng thái "thanh toán lỗi", khách có thể thanh toán lại.
 *  Hủy đơn: hoàn kho + hoàn lượt voucher (nếu đã trừ), gửi email thông báo.
 */
class Order_service {

	const PAY_COD = 2;
	const PAY_VNPAY = 1;

	protected $CI;
	public $error = '';

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model('Mshoporder');
		$this->CI->load->model('Mvoucher');
		$this->CI->load->library('Shopcart');
		$this->CI->load->library('Mailer');
		$this->CI->load->library('Vnpay');
	}

	/** Tìm khách theo email, chưa có thì tạo khách vãng lai. */
	public function find_or_create_customer($name, $phone, $email, $address = '')
	{
		$row = $this->CI->db->where('email', $email)->where('trash', 1)->limit(1)->get('db_customer')->row_array();
		if ($row) return $row;
		$this->CI->db->insert('db_customer', array(
			'fullname' => $name,
			'username' => '',
			'password' => '',
			'phone'    => $phone,
			'email'    => $email,
			'address'  => $address,
			'created'  => date('Y-m-d H:i:s'),
			'status'   => 1,
			'trash'    => 1,
		));
		return $this->CI->db->where('id', $this->CI->db->insert_id())->get('db_customer')->row_array();
	}

	/**
	 * Tạo đơn hàng từ giỏ hàng.
	 * @param array $info  fullname, phone, email, address, province, district, note, payment_type
	 * @return array|false đơn hàng vừa tạo
	 */
	public function place_order(array $customer, array $info)
	{
		$cart = $this->CI->shopcart;
		$sum = $cart->summary();
		if (empty($sum['items']))
		{
			$this->error = 'Giỏ hàng trống.';
			return FALSE;
		}
		if ($cart->has_stock_problem())
		{
			$this->error = 'Một số sản phẩm không đủ số lượng trong kho, vui lòng cập nhật lại giỏ hàng.';
			return FALSE;
		}
		$coupon = ($sum['coupon'] && $sum['coupon']['ok']) ? $sum['coupon']['voucher'] : NULL;
		$payment_type = ((int) $info['payment_type'] === self::PAY_VNPAY) ? self::PAY_VNPAY : self::PAY_COD;

		$order = array(
			'orderCode'      => $this->CI->Mshoporder->generate_code(),
			'customerid'     => (int) $customer['id'],
			'orderdate'      => date('Y-m-d H:i:s'),
			'fullname'       => $info['fullname'],
			'phone'          => $info['phone'],
			'email'          => $info['email'],
			'subtotal'       => $sum['subtotal'],
			'money'          => $sum['total'],
			'price_ship'     => $sum['shipping'],
			'coupon'         => $sum['discount'],
			'coupon_code'    => $coupon ? $coupon['code'] : NULL,
			'discount_id'    => $coupon ? $coupon['id'] : NULL,
			'province'       => (int) $info['province'],
			'district'       => (int) $info['district'],
			'address'        => $info['address'],
			'note'           => isset($info['note']) ? mb_substr($info['note'], 0, 500) : '',
			'payment_type'   => $payment_type,
			'payment_status' => 0,
			'status'         => 0,
			'trash'          => 1,
			'updated_at'     => date('Y-m-d H:i:s'),
		);
		$id = $this->CI->Mshoporder->create($order, array_values($sum['items']));
		if ( ! $id)
		{
			$this->error = 'Không thể tạo đơn hàng, vui lòng thử lại.';
			return FALSE;
		}
		$order = $this->CI->Mshoporder->find($id);
		$cart->clear();

		if ($payment_type === self::PAY_COD)
		{
			$this->apply_stock($order);
			$this->send_mail($order, 'placed');
		}
		return $this->CI->Mshoporder->find($id);
	}

	/** Trừ kho + tăng lượt dùng voucher (chỉ 1 lần) */
	public function apply_stock($order)
	{
		if ((int) $order['stock_applied'] === 1) return;
		$items = $this->CI->Mshoporder->items($order['id']);
		$this->CI->Mshoporder->change_stock($items, +1);
		if ( ! empty($order['discount_id'])) $this->CI->Mvoucher->increase_usage($order['discount_id']);
		$this->CI->Mshoporder->update($order['id'], array('stock_applied' => 1));
	}

	/** Hoàn kho + hoàn lượt voucher */
	public function revert_stock($order)
	{
		if ((int) $order['stock_applied'] !== 1) return;
		$items = $this->CI->Mshoporder->items($order['id']);
		$this->CI->Mshoporder->change_stock($items, -1);
		if ( ! empty($order['discount_id'])) $this->CI->Mvoucher->decrease_usage($order['discount_id']);
		$this->CI->Mshoporder->update($order['id'], array('stock_applied' => 0));
	}

	// ======================= VNPAY =======================

	/** Tạo giao dịch mới cho đơn hàng và trả về URL thanh toán VNPAY */
	public function vnpay_url($order, $bank_code = '')
	{
		if ( ! $this->CI->vnpay->is_configured())
		{
			$this->error = 'Chưa cấu hình VNPAY trong file .env';
			return FALSE;
		}
		$txn_ref = $order['orderCode'].date('His');
		$this->CI->Mshoporder->create_payment(array(
			'order_id' => $order['id'],
			'method'   => 'vnpay',
			'txn_ref'  => $txn_ref,
			'amount'   => (int) $order['money'],
			'status'   => 0,
		));
		return $this->CI->vnpay->create_payment_url($txn_ref, (int) $order['money'], 'Thanh toan don hang '.$order['orderCode'], $bank_code);
	}

	/**
	 * Xử lý kết quả VNPAY (dùng chung cho Return URL và IPN, đảm bảo idempotent).
	 * @return array ('code' => RspCode theo chuẩn IPN, 'message', 'order', 'success')
	 */
	public function handle_vnpay(array $params)
	{
		$vnp = $this->CI->vnpay;
		if ( ! $vnp->verify($params))
		{
			return array('code' => '97', 'message' => 'Chữ ký không hợp lệ', 'order' => NULL, 'success' => FALSE);
		}
		$payment = $this->CI->Mshoporder->payment_by_txn(isset($params['vnp_TxnRef']) ? $params['vnp_TxnRef'] : '');
		if ( ! $payment)
		{
			return array('code' => '01', 'message' => 'Không tìm thấy giao dịch', 'order' => NULL, 'success' => FALSE);
		}
		$order = $this->CI->Mshoporder->find($payment['order_id']);
		if ( ! $order)
		{
			return array('code' => '01', 'message' => 'Không tìm thấy đơn hàng', 'order' => NULL, 'success' => FALSE);
		}
		if ((int) $params['vnp_Amount'] !== (int) $payment['amount'] * 100)
		{
			return array('code' => '04', 'message' => 'Số tiền không hợp lệ', 'order' => $order, 'success' => FALSE);
		}
		// Đã xử lý trước đó (IPN và Return cùng gọi)
		if ((int) $payment['status'] !== 0)
		{
			return array('code' => '02', 'message' => 'Giao dịch đã được xác nhận trước đó', 'order' => $order, 'success' => (int) $payment['status'] === 1);
		}

		$success = $vnp->is_success($params);
		$pay_date = ! empty($params['vnp_PayDate']) ? DateTime::createFromFormat('YmdHis', $params['vnp_PayDate']) : NULL;
		$this->CI->Mshoporder->update_payment($payment['id'], array(
			'bank_code'          => isset($params['vnp_BankCode']) ? $params['vnp_BankCode'] : NULL,
			'card_type'          => isset($params['vnp_CardType']) ? $params['vnp_CardType'] : NULL,
			'transaction_no'     => isset($params['vnp_TransactionNo']) ? $params['vnp_TransactionNo'] : NULL,
			'response_code'      => isset($params['vnp_ResponseCode']) ? $params['vnp_ResponseCode'] : NULL,
			'transaction_status' => isset($params['vnp_TransactionStatus']) ? $params['vnp_TransactionStatus'] : NULL,
			'status'             => $success ? 1 : 2,
			'pay_date'           => $pay_date ? $pay_date->format('Y-m-d H:i:s') : NULL,
			'raw_data'           => json_encode($params, JSON_UNESCAPED_UNICODE),
		));

		if ($success)
		{
			if ((int) $order['payment_status'] !== 1)
			{
				$this->CI->Mshoporder->update($order['id'], array('payment_status' => 1, 'paid_at' => date('Y-m-d H:i:s')));
				$order = $this->CI->Mshoporder->find($order['id']);
				// Đơn đã bị hủy trong lúc chờ thanh toán: vẫn ghi nhận tiền để hoàn
				if (in_array((int) $order['status'], array(0, 1, 2)))
				{
					$this->apply_stock($order);
				}
				$this->send_mail($this->CI->Mshoporder->find($order['id']), 'paid');
			}
		}
		elseif ((int) $order['payment_status'] !== 1)
		{
			$this->CI->Mshoporder->update($order['id'], array('payment_status' => 2));
		}
		return array(
			'code'    => '00',
			'message' => $vnp->response_message(isset($params['vnp_ResponseCode']) ? $params['vnp_ResponseCode'] : '99'),
			'order'   => $this->CI->Mshoporder->find($order['id']),
			'success' => $success,
		);
	}

	// ======================= TRẠNG THÁI =======================

	/**
	 * Chuyển trạng thái đơn hàng.
	 * @param string $actor 'admin' | 'customer'
	 */
	public function change_status($order, $new, $actor = 'admin')
	{
		$cur = (int) $order['status'];
		$new = (int) $new;
		$this->error = '';
		$allowed = array(
			0 => array(1, 3, 4),
			1 => array(2, 4),
		);
		if ( ! isset($allowed[$cur]) || ! in_array($new, $allowed[$cur]))
		{
			$this->error = 'Không thể chuyển đơn từ "'.order_status($cur).'" sang "'.order_status($new).'".';
			return FALSE;
		}
		if ($actor === 'customer' && ! ($cur === 0 && $new === 3))
		{
			$this->error = 'Bạn chỉ có thể hủy đơn hàng đang chờ duyệt.';
			return FALSE;
		}
		if ($new === 1 && (int) $order['payment_type'] === self::PAY_VNPAY && (int) $order['payment_status'] !== 1)
		{
			$this->error = 'Đơn hàng thanh toán VNPAY chưa được thanh toán, chưa thể duyệt giao hàng.';
			return FALSE;
		}

		$data = array('status' => $new);
		if ($new === 2 && (int) $order['payment_status'] !== 1)
		{
			// COD: giao hàng thành công = đã thu tiền
			$data['payment_status'] = 1;
			$data['paid_at'] = date('Y-m-d H:i:s');
		}
		if (in_array($new, array(3, 4)))
		{
			$this->revert_stock($order);
			if ((int) $order['payment_status'] === 1) $data['payment_status'] = 3; // cần hoàn tiền
		}
		$this->CI->Mshoporder->update($order['id'], $data);
		$order = $this->CI->Mshoporder->find($order['id']);

		// Đơn VNPAY chưa thanh toán bị hủy: không gửi mail (khách chưa nhận mail xác nhận nào)
		$silent = in_array($new, array(3, 4)) && (int) $order['payment_type'] === self::PAY_VNPAY && (int) $order['email_sent'] === 0;
		if ( ! $silent)
		{
			$map = array(1 => 'shipping', 2 => 'delivered', 3 => 'cancelled', 4 => 'cancelled');
			$this->send_mail($order, $map[$new]);
		}
		return TRUE;
	}

	/** Đơn online đã thanh toán nhưng bị hủy: xác nhận đã hoàn tiền cho khách */
	public function mark_refunded($order)
	{
		if ((int) $order['payment_status'] !== 3)
		{
			$this->error = 'Đơn hàng không ở trạng thái chờ hoàn tiền.';
			return FALSE;
		}
		$this->CI->Mshoporder->update($order['id'], array('payment_status' => 4));
		return TRUE;
	}

	/** Các thao tác hợp lệ cho admin theo trạng thái đơn + loại thanh toán */
	public function admin_actions($o)
	{
		$st = (int) $o['status'];
		$online = (int) $o['payment_type'] === self::PAY_VNPAY;
		$paid = (int) $o['payment_status'] === 1;
		$a = array();
		if ($st === 0)
		{
			if ( ! $online || $paid) $a[] = array('status' => 1, 'label' => 'Xác nhận & giao hàng', 'icon' => 'fa-truck', 'class' => 'btn-primary', 'confirm' => 'Xác nhận đơn hàng và chuyển sang đang giao?');
			$a[] = array('status' => 4, 'label' => $online && ! $paid ? 'Hủy đơn (chưa thanh toán)' : 'Hủy đơn', 'icon' => 'fa-ban', 'class' => 'btn-default', 'confirm' => $online && $paid ? 'Hủy đơn đã thanh toán online? Đơn sẽ chuyển sang chờ hoàn tiền.' : 'Xác nhận hủy đơn hàng này?');
		}
		elseif ($st === 1)
		{
			$a[] = array('status' => 2, 'label' => $online ? 'Đã giao hàng' : 'Đã giao & thu tiền COD', 'icon' => 'fa-check', 'class' => 'btn-success', 'confirm' => $online ? 'Xác nhận khách đã nhận hàng?' : 'Xác nhận đã giao hàng và thu đủ tiền COD?');
			$a[] = array('status' => 4, 'label' => 'Hủy / hoàn hàng', 'icon' => 'fa-ban', 'class' => 'btn-default', 'confirm' => 'Hủy đơn đang giao (hàng hoàn về kho)?');
		}
		if ((int) $o['payment_status'] === 3)
		{
			$a[] = array('status' => 'refund', 'label' => 'Xác nhận đã hoàn tiền', 'icon' => 'fa-undo', 'class' => 'btn-warning', 'confirm' => 'Xác nhận đã hoàn tiền cho khách?');
		}
		return $a;
	}

	// ======================= EMAIL =======================

	public function send_mail($order, $type)
	{
		$subjects = array(
			'placed'    => 'Xác nhận đơn hàng #%s',
			'paid'      => 'Thanh toán thành công đơn hàng #%s',
			'shipping'  => 'Đơn hàng #%s đang được giao đến bạn',
			'delivered' => 'Đơn hàng #%s đã giao thành công',
			'cancelled' => 'Đơn hàng #%s đã bị hủy',
			'resend'    => 'Thông tin đơn hàng #%s',
		);
		if (empty($order['email']) || ! isset($subjects[$type])) return FALSE;

		$items = $this->CI->Mshoporder->items($order['id']);
		$images = array();
		foreach ($items as $k => $it)
		{
			if ( ! empty($it['avatar']) && is_file(FCPATH.'public/images/products/'.$it['avatar']))
			{
				$images['p'.$k] = FCPATH.'public/images/products/'.$it['avatar'];
			}
		}
		$payments = $this->CI->Mshoporder->payments($order['id']);
		$data = array(
			'type'     => $type,
			'order'    => $order,
			'items'    => $items,
			'address'  => $this->CI->Mshoporder->address_text($order),
			'payment'  => $payments ? $payments[0] : NULL,
			'track_url'=> base_url('don-hang/'.$order['orderCode'].'?email='.rawurlencode($order['email'])),
		);
		$ok = $this->CI->mailer->send($order['email'], sprintf($subjects[$type], $order['orderCode']).' - '.shop_name(), 'order', $data, $images);
		if ($ok && in_array($type, array('placed', 'paid', 'resend')))
		{
			$this->CI->Mshoporder->update($order['id'], array('email_sent' => 1));
		}
		return $ok;
	}
}
