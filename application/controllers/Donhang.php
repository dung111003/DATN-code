<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Tra cứu đơn hàng bằng mã đơn + email / số điện thoại (dành cho cả khách vãng lai). */
class Donhang extends CI_Controller {

	function __construct()
	{
		parent::__construct();
		$this->load->model('Mshoporder');
		$this->data['com'] = 'giohang';
	}

	public function lookup()
	{
		$code = strtoupper(trim((string) $this->input->get('code')));
		$contact = trim((string) $this->input->get('contact'));
		if ($code !== '')
		{
			$order = $this->Mshoporder->find_code($code);
			if ($order && $contact !== '' && (strcasecmp($order['email'], $contact) === 0 || $order['phone'] === $contact))
			{
				$this->grant($order);
				redirect('dat-hang/ket-qua/'.$order['orderCode']);
			}
			$this->data['error'] = 'Không tìm thấy đơn hàng khớp với mã và email / số điện thoại đã nhập.';
		}
		$this->data['title'] = 'Tra cứu đơn hàng - '.shop_name();
		$this->data['view'] = 'lookup';
		$this->load->view('frontend/layout', $this->data);
	}

	/** Liên kết trong email: /don-hang/{mã}?email=... */
	public function view($code = '')
	{
		$order = $this->Mshoporder->find_code($code);
		$email = (string) $this->input->get('email');
		if ($order && $email !== '' && strcasecmp($order['email'], $email) === 0)
		{
			$this->grant($order);
			redirect('dat-hang/ket-qua/'.$order['orderCode']);
		}
		redirect('tra-cuu-don-hang?code='.rawurlencode($code));
	}

	protected function grant($order)
	{
		$codes = (array) $this->session->userdata('my_orders');
		$codes[] = $order['orderCode'];
		$this->session->set_userdata('my_orders', array_slice(array_unique($codes), -20));
	}
}
