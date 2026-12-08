<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Đơn hàng, chi tiết đơn hàng và giao dịch thanh toán.
 */
class Mshoporder extends CI_Model {

	public function generate_code()
	{
		do {
			$code = 'DH'.date('ymd').strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4));
		} while ($this->db->where('orderCode', $code)->count_all_results('db_order') > 0);
		return $code;
	}

	/** Tạo đơn + chi tiết trong 1 transaction. @return int|false id đơn hàng */
	public function create(array $order, array $items)
	{
		$this->db->trans_start();
		$this->db->insert('db_order', $order);
		$order_id = $this->db->insert_id();
		foreach ($items as $i)
		{
			$this->db->insert('db_orderdetail', array(
				'orderid'   => $order_id,
				'productid' => $i['id'],
				'count'     => $i['qty'],
				'price'     => $i['price'],
				'trash'     => 1,
				'status'    => 1,
			));
		}
		$this->db->trans_complete();
		return $this->db->trans_status() ? $order_id : FALSE;
	}

	public function find($id)
	{
		return $this->db->where('id', (int) $id)->get('db_order')->row_array();
	}

	public function find_code($code)
	{
		return $this->db->where('orderCode', $code)->get('db_order')->row_array();
	}

	public function update($id, array $data)
	{
		$data['updated_at'] = date('Y-m-d H:i:s');
		$this->db->where('id', (int) $id)->update('db_order', $data);
	}

	/** Chi tiết đơn (LEFT JOIN để không lỗi khi sản phẩm đã bị xóa) */
	public function items($order_id)
	{
		return $this->db->select('d.*, d.price AS unit_price, d.count AS qty, COALESCE(p.name, CONCAT("Sản phẩm #", d.productid)) AS name, p.avatar, p.alias', FALSE)
			->from('db_orderdetail d')->join('db_product p', 'p.id = d.productid', 'left')
			->where('d.orderid', (int) $order_id)->get()->result_array();
	}

	public function address_text($order)
	{
		$parts = array();
		if ( ! empty($order['address'])) $parts[] = $order['address'];
		$d = $this->db->select('name')->where('id', (int) $order['district'])->get('db_district')->row_array();
		$p = $this->db->select('name')->where('id', (int) $order['province'])->get('db_province')->row_array();
		if ($d) $parts[] = $d['name'];
		if ($p) $parts[] = $p['name'];
		return implode(', ', $parts);
	}

	public function customer_orders($customer_id, $status = NULL)
	{
		$this->db->where('customerid', (int) $customer_id)->where('trash', 1);
		if ($status !== NULL && $status !== '') $this->db->where('status', (int) $status);
		return $this->db->order_by('orderdate', 'desc')->get('db_order')->result_array();
	}

	public function customer_stats($customer_id)
	{
		return $this->db->query('SELECT COUNT(*) total, SUM(status = 0) pending, SUM(status = 1) shipping, SUM(status = 2) done,
			COALESCE(SUM(CASE WHEN payment_status = 1 THEN money END),0) spent
			FROM db_order WHERE customerid = ? AND trash = 1', array((int) $customer_id))->row_array();
	}

	// ---------------- Thanh toán ----------------

	public function create_payment(array $data)
	{
		$data['created_at'] = date('Y-m-d H:i:s');
		$this->db->insert('db_payment', $data);
		return $this->db->insert_id();
	}

	public function payment_by_txn($txn_ref)
	{
		return $this->db->where('txn_ref', $txn_ref)->get('db_payment')->row_array();
	}

	public function update_payment($id, array $data)
	{
		$data['updated_at'] = date('Y-m-d H:i:s');
		$this->db->where('id', (int) $id)->update('db_payment', $data);
	}

	public function payments($order_id)
	{
		return $this->db->where('order_id', (int) $order_id)->order_by('id', 'desc')->get('db_payment')->result_array();
	}

	// ---------------- Kho ----------------

	public function change_stock(array $items, $direction)
	{
		foreach ($items as $i)
		{
			$qty = (int) $i['qty'] * ($direction > 0 ? 1 : -1);
			$this->db->set('number_buy', 'GREATEST(number_buy + ('.$qty.'), 0)', FALSE)
				->where('id', (int) $i['productid'])->update('db_product');
		}
	}

	// ---------------- ADMIN ----------------

	protected function apply_filters(array $f)
	{
		$this->db->from('db_order o');
		$this->db->where('o.trash', isset($f['trash']) ? (int) $f['trash'] : 1);
		if ( ! empty($f['q']))
		{
			$this->db->group_start()->like('o.orderCode', $f['q'])->or_like('o.fullname', $f['q'])
				->or_like('o.phone', $f['q'])->or_like('o.email', $f['q'])->group_end();
		}
		if (isset($f['status']) && $f['status'] !== '' && $f['status'] !== NULL)
		{
			switch ((string) $f['status'])
			{
				case 'await_pay': // Online chưa thanh toán
					$this->db->where('o.status', 0)->where('o.payment_type', 1)->where('o.payment_status !=', 1); break;
				case '0':         // Chờ xác nhận (COD mới đặt hoặc online đã thanh toán)
					$this->db->where('o.status', 0)->where('(o.payment_type = 2 OR o.payment_status = 1)', NULL, FALSE); break;
				case 'cancelled':
					$this->db->where_in('o.status', array(3, 4)); break;
				case 'refund':
					$this->db->where('o.payment_status', 3); break;
				default:
					$this->db->where('o.status', (int) $f['status']);
			}
		}
		if ( ! empty($f['payment_type'])) $this->db->where('o.payment_type', (int) $f['payment_type']);
		if (isset($f['payment_status']) && $f['payment_status'] !== '') $this->db->where('o.payment_status', (int) $f['payment_status']);
		if ( ! empty($f['from'])) $this->db->where('o.orderdate >=', $f['from'].' 00:00:00');
		if ( ! empty($f['to']))   $this->db->where('o.orderdate <=', $f['to'].' 23:59:59');
		if ( ! empty($f['province'])) $this->db->where('o.province', (int) $f['province']);
		if ( ! empty($f['customer'])) $this->db->where('o.customerid', (int) $f['customer']);
		if ( ! empty($f['coupon'])) $this->db->where('o.coupon >', 0);
	}

	public function admin_list(array $f, $limit, $offset = 0)
	{
		$this->db->select('o.*, pv.name AS province_name, (SELECT SUM(d.count) FROM db_orderdetail d WHERE d.orderid = o.id) AS total_qty', FALSE);
		$this->apply_filters($f);
		$this->db->join('db_province pv', 'pv.id = o.province', 'left');
		$sort = isset($f['sort']) ? $f['sort'] : '';
		switch ($sort)
		{
			case 'money_desc': $this->db->order_by('o.money', 'desc'); break;
			case 'money_asc':  $this->db->order_by('o.money', 'asc'); break;
			case 'oldest':     $this->db->order_by('o.orderdate', 'asc'); break;
			default:           $this->db->order_by('o.orderdate', 'desc');
		}
		if ($limit) $this->db->limit($limit, $offset);
		return $this->db->get()->result_array();
	}

	public function admin_count(array $f)
	{
		$this->apply_filters($f);
		return $this->db->count_all_results();
	}

	public function admin_sum(array $f)
	{
		$this->db->select('COALESCE(SUM(o.money),0) AS total', FALSE);
		$this->apply_filters($f);
		return (int) $this->db->get()->row()->total;
	}

	/** Đếm số đơn theo từng tab trạng thái */
	public function status_counts(array $f)
	{
		$out = array();
		foreach (array('', 'await_pay', '0', '1', '2', 'cancelled', 'refund') as $k)
		{
			$f['status'] = $k;
			$out[$k === '' ? 'all' : $k] = $this->admin_count($f);
		}
		return $out;
	}
}
