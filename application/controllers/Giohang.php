<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Giohang extends CI_Controller {

	function __construct()
	{
		parent::__construct();
		$this->load->model('Mcatalog');
		$this->load->model('Mshoporder');
		$this->load->model('frontend/Mprovince');
		$this->load->model('frontend/Mdistrict');
		$this->load->library('Shopcart');
		$this->data['com'] = 'giohang';
	}

	/** Trang giỏ hàng */
	public function index()
	{
		$this->data['sum'] = $this->shopcart->summary();
		$this->data['stock_problem'] = $this->shopcart->has_stock_problem();
		$this->data['suggest'] = $this->Mcatalog->products(array_merge($this->Mcatalog->parse_filters(array()), array('sort' => 'bestseller', 'instock' => 1)), 10);
		$this->data['title'] = 'Giỏ hàng của bạn - '.shop_name();
		$this->data['view'] = 'index';
		$this->load->view('frontend/layout', $this->data);
	}

	/** Trang thanh toán + đặt hàng */
	public function checkout()
	{
		if ($this->shopcart->is_empty())
		{
			redirect('gio-hang');
		}
		$customer = $this->session->userdata('sessionKhachHang');
		if ($customer)
		{
			// Lấy thông tin mới nhất
			$customer = $this->db->where('id', (int) $customer['id'])->get('db_customer')->row_array();
		}

		$this->form_validation->set_rules('fullname', 'Họ và tên', 'trim|required|min_length[3]|max_length[100]');
		$this->form_validation->set_rules('phone', 'Số điện thoại', array('trim', 'required', 'regex_match[/^(0|\+84)[0-9]{9,10}$/]'), array('regex_match' => 'Số điện thoại không hợp lệ.'));
		$this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email|max_length[100]');
		$this->form_validation->set_rules('province', 'Tỉnh / Thành phố', 'required|integer');
		$this->form_validation->set_rules('district', 'Quận / Huyện', 'required|integer');
		$this->form_validation->set_rules('address', 'Địa chỉ nhận hàng', 'trim|required|min_length[5]|max_length[255]');
		$this->form_validation->set_rules('payment_type', 'Phương thức thanh toán', 'required|in_list[1,2]');
		$this->form_validation->set_message('required', '{field} không được để trống.');

		if ($this->form_validation->run() === TRUE)
		{
			$this->load->library('Order_service');
			$info = array(
				'fullname'     => $this->input->post('fullname', TRUE),
				'phone'        => $this->input->post('phone', TRUE),
				'email'        => strtolower($this->input->post('email', TRUE)),
				'province'     => $this->input->post('province'),
				'district'     => $this->input->post('district'),
				'address'      => $this->input->post('address', TRUE),
				'note'         => (string) $this->input->post('note', TRUE),
				'payment_type' => $this->input->post('payment_type'),
			);
			if ( ! $customer)
			{
				$customer = $this->order_service->find_or_create_customer($info['fullname'], $info['phone'], $info['email'], $info['address']);
			}
			elseif (empty($customer['address']))
			{
				$this->db->where('id', $customer['id'])->update('db_customer', array('address' => $info['address']));
			}

			$order = $this->order_service->place_order($customer, $info);
			if ( ! $order)
			{
				$this->session->set_flashdata('toast', array('type' => 'error', 'message' => $this->order_service->error));
				redirect('gio-hang');
			}
			$this->remember_order($order['orderCode']);

			if ((int) $order['payment_type'] === Order_service::PAY_VNPAY)
			{
				$url = $this->order_service->vnpay_url($order, (string) $this->input->post('bank_code'));
				if ($url)
				{
					redirect($url);
				}
				$this->session->set_flashdata('toast', array('type' => 'error', 'message' => $this->order_service->error));
			}
			redirect('dat-hang/ket-qua/'.$order['orderCode']);
		}

		$this->data['customer'] = $customer;
		$this->data['sum'] = $this->shopcart->summary();
		$this->data['stock_problem'] = $this->shopcart->has_stock_problem();
		$this->data['provinces'] = $this->Mprovince->province_all();
		$province = set_value('province');
		$this->data['districts'] = $province ? $this->Mdistrict->district_provinceid($province) : array();
		$this->load->model('Mvoucher');
		$this->data['vouchers'] = $this->Mvoucher->public_active(6);
		$this->data['title'] = 'Thanh toán - '.shop_name();
		$this->data['view'] = 'checkout';
		$this->load->view('frontend/layout', $this->data);
	}

	/** Trang kết quả đặt hàng / thanh toán */
	public function result($code = '')
	{
		$order = $code ? $this->Mshoporder->find_code($code) : NULL;
		if ( ! $order || ! $this->can_view($order))
		{
			redirect('tra-cuu-don-hang');
		}
		$this->data['order'] = $order;
		$this->data['items'] = $this->Mshoporder->items($order['id']);
		$this->data['address'] = $this->Mshoporder->address_text($order);
		$this->data['payments'] = $this->Mshoporder->payments($order['id']);
		$this->data['vnp_message'] = $this->session->flashdata('vnp_message');
		$this->data['title'] = 'Kết quả đặt hàng #'.$order['orderCode'];
		$this->data['view'] = 'result';
		$this->load->view('frontend/layout', $this->data);
	}

	protected function remember_order($code)
	{
		$codes = (array) $this->session->userdata('my_orders');
		$codes[] = $code;
		$this->session->set_userdata('my_orders', array_slice(array_unique($codes), -20));
	}

	protected function can_view($order)
	{
		$customer = $this->session->userdata('sessionKhachHang');
		if ($customer && (int) $customer['id'] === (int) $order['customerid']) return TRUE;
		return in_array($order['orderCode'], (array) $this->session->userdata('my_orders'));
	}

	// ================= AJAX =================

	public function district()
	{
		$list = $this->Mdistrict->district_provinceid((int) $this->input->post('provinceid'));
		$html = '<option value="">— Chọn quận / huyện —</option>';
		foreach ($list as $row)
		{
			$html .= '<option value="'.(int) $row['id'].'">'.e($row['name']).'</option>';
		}
		$this->output->set_content_type('application/json')->set_output(json_encode($html));
	}

	public function coupon()
	{
		$res = $this->shopcart->apply_coupon((string) $this->input->post('code'));
		unset($res['voucher']);
		$this->output->set_content_type('application/json')->set_output(json_encode($res));
	}

	public function removecoupon()
	{
		$this->shopcart->remove_coupon();
		$this->output->set_content_type('application/json')->set_output(json_encode(array('ok' => TRUE, 'message' => 'Đã bỏ mã giảm giá.')));
	}
}
