<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Thanh toán VNPAY
 *  - /thanh-toan/vnpay/{mã đơn}   : tạo lại giao dịch cho đơn chưa thanh toán (thanh toán lại)
 *  - /thanh-toan/vnpay-return     : VNPAY chuyển khách về sau khi thanh toán
 *  - /api/vnpay-ipn               : VNPAY gọi server-to-server xác nhận giao dịch
 */
class Payment extends CI_Controller {

	function __construct()
	{
		parent::__construct();
		$this->load->library('Order_service');
	}

	public function pay($code = '')
	{
		$order = $this->Mshoporder->find_code($code);
		$customer = $this->session->userdata('sessionKhachHang');
		$mine = $order && (($customer && (int) $customer['id'] === (int) $order['customerid'])
			|| in_array($order['orderCode'], (array) $this->session->userdata('my_orders')));
		if ( ! $mine)
		{
			redirect('tra-cuu-don-hang');
		}
		if ((int) $order['payment_type'] !== Order_service::PAY_VNPAY || (int) $order['payment_status'] === 1 || (int) $order['status'] !== 0)
		{
			$this->session->set_flashdata('toast', array('type' => 'info', 'message' => 'Đơn hàng này không cần thanh toán thêm.'));
			redirect('dat-hang/ket-qua/'.$order['orderCode']);
		}
		$url = $this->order_service->vnpay_url($order);
		if ( ! $url)
		{
			$this->session->set_flashdata('toast', array('type' => 'error', 'message' => $this->order_service->error));
			redirect('dat-hang/ket-qua/'.$order['orderCode']);
		}
		redirect($url);
	}

	public function vnpay_return()
	{
		$params = $this->input->get() ?: array();
		$res = $this->order_service->handle_vnpay($params);
		if ( ! $res['order'])
		{
			$this->session->set_flashdata('toast', array('type' => 'error', 'message' => 'Không xác thực được giao dịch: '.$res['message']));
			redirect('gio-hang');
		}
		$order = $res['order'];
		$codes = (array) $this->session->userdata('my_orders');
		$codes[] = $order['orderCode'];
		$this->session->set_userdata('my_orders', array_slice(array_unique($codes), -20));
		$this->session->set_flashdata('vnp_message', $res['message']);
		redirect('dat-hang/ket-qua/'.$order['orderCode']);
	}

	public function vnpay_ipn()
	{
		$params = $this->input->get() ?: array();
		$res = $this->order_service->handle_vnpay($params);
		$messages = array(
			'00' => 'Confirm Success',
			'01' => 'Order not found',
			'02' => 'Order already confirmed',
			'04' => 'Invalid amount',
			'97' => 'Invalid signature',
		);
		$code = $res['code'];
		$this->output->set_content_type('application/json')->set_output(json_encode(array(
			'RspCode' => $code,
			'Message' => isset($messages[$code]) ? $messages[$code] : 'Unknown error',
		)));
	}
}
