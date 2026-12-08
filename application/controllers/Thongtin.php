<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Thongtin extends CI_Controller {

	protected $customer;

	function __construct()
	{
		parent::__construct();
		$this->data['com'] = 'thongtin';
		$this->load->model('Mshoporder');
		$sess = $this->session->userdata('sessionKhachHang');
		if ( ! $sess)
		{
			redirect('dang-nhap');
		}
		$this->customer = $this->db->where('id', (int) $sess['id'])->get('db_customer')->row_array();
		if ( ! $this->customer)
		{
			$this->session->unset_userdata('sessionKhachHang');
			redirect('dang-nhap');
		}
		$this->data['info'] = $this->customer;
	}

	public function index()
	{
		$status = $this->input->get('status');
		$status = ($status === NULL || $status === '') ? NULL : (int) $status;
		$orders = $this->Mshoporder->customer_orders($this->customer['id'], $status);
		foreach ($orders as &$o)
		{
			$o['items'] = $this->Mshoporder->items($o['id']);
		}
		$this->data['orders'] = $orders;
		$this->data['status'] = $status;
		$this->data['stats'] = $this->Mshoporder->customer_stats($this->customer['id']);
		$this->data['title'] = 'Tài khoản của tôi - '.shop_name();
		$this->data['view'] = 'index';
		$this->load->view('frontend/layout', $this->data);
	}

	public function order($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order || (int) $order['customerid'] !== (int) $this->customer['id']) show_404();
		$this->data['order'] = $order;
		$this->data['items'] = $this->Mshoporder->items($order['id']);
		$this->data['address'] = $this->Mshoporder->address_text($order);
		$this->data['payments'] = $this->Mshoporder->payments($order['id']);
		$this->data['title'] = 'Đơn hàng #'.$order['orderCode'];
		$this->data['view'] = 'detail';
		$this->load->view('frontend/layout', $this->data);
	}

	/** Khách hủy đơn (chỉ khi đang chờ duyệt) */
	public function cancel($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order || (int) $order['customerid'] !== (int) $this->customer['id']) show_404();
		$this->load->library('Order_service');
		if ($this->order_service->change_status($order, 3, 'customer'))
		{
			$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Đã hủy đơn hàng #'.$order['orderCode'].'.'));
		}
		else
		{
			$this->session->set_flashdata('toast', array('type' => 'error', 'message' => $this->order_service->error));
		}
		redirect('account/orders/'.$order['id']);
	}

	/** Giữ tương thích link cũ thongtin/update/{id} */
	public function update($id = 0)
	{
		$this->cancel($id);
	}

	public function profile()
	{
		$this->form_validation->set_rules('fullname', 'Họ và tên', 'trim|required|min_length[3]|max_length[100]');
		$this->form_validation->set_rules('phone', 'Số điện thoại', 'trim|required|max_length[13]');
		$this->form_validation->set_rules('address', 'Địa chỉ', 'trim|max_length[255]');
		if ($this->form_validation->run() === TRUE)
		{
			$data = array(
				'fullname' => $this->input->post('fullname', TRUE),
				'phone'    => $this->input->post('phone', TRUE),
				'address'  => (string) $this->input->post('address', TRUE),
			);
			$this->db->where('id', $this->customer['id'])->update('db_customer', $data);
			$this->session->set_userdata('sessionKhachHang_name', $data['fullname']);
			$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Cập nhật thông tin thành công.'));
		}
		else
		{
			$this->session->set_flashdata('toast', array('type' => 'error', 'message' => strip_tags(validation_errors()) ?: 'Dữ liệu không hợp lệ.'));
		}
		redirect('thong-tin-khach-hang');
	}

	public function reset_password()
	{
		$this->form_validation->set_rules('password_old', 'Mật khẩu hiện tại', 'required|callback_check_password');
		$this->form_validation->set_rules('password', 'Mật khẩu mới', 'required|min_length[6]|max_length[32]');
		$this->form_validation->set_rules('re_password', 'Nhập lại mật khẩu', 'required|matches[password]');
		if ($this->form_validation->run() === TRUE)
		{
			$this->db->where('id', $this->customer['id'])->update('db_customer', array('password' => md5($this->input->post('password'))));
			$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Đổi mật khẩu thành công!'));
			redirect('thong-tin-khach-hang');
		}
		$this->data['title'] = 'Đổi mật khẩu - '.shop_name();
		$this->data['view'] = 'reset_password';
		$this->load->view('frontend/layout', $this->data);
	}

	public function check_password($password)
	{
		if (md5($password) !== $this->customer['password'])
		{
			$this->form_validation->set_message('check_password', 'Mật khẩu hiện tại không chính xác.');
			return FALSE;
		}
		return TRUE;
	}
}
