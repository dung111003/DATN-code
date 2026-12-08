<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Configuration extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->data['com'] = 'configuration';
	}

	public function update($id = 1)
	{
		$this->require_admin();
		$row = $this->db->get('db_config')->row_array();
		$this->form_validation->set_rules('priceShip', 'Phí vận chuyển', 'required|integer|greater_than_equal_to[0]');
		$this->form_validation->set_rules('free_ship_min', 'Ngưỡng miễn phí vận chuyển', 'required|integer|greater_than_equal_to[0]');
		$this->form_validation->set_rules('title', 'Tên website', 'trim|max_length[100]');
		if ($this->form_validation->run() === TRUE)
		{
			$this->db->where('id', $row['id'])->update('db_config', array(
				'priceShip'     => (int) $this->input->post('priceShip'),
				'free_ship_min' => (int) $this->input->post('free_ship_min'),
				'title'         => (string) $this->input->post('title', TRUE),
				'description'   => (string) $this->input->post('description', TRUE),
			));
			$this->session->set_flashdata('success', 'Đã lưu cấu hình');
			redirect('admin/configuration/update');
		}
		$this->data['row'] = $row;
		$this->render('update', 'Cấu hình hệ thống');
	}

	/** Gửi email thử tới địa chỉ shop để kiểm tra SMTP */
	public function test_mail()
	{
		$this->require_admin();
		$to = $this->input->post('to') ?: env('SHOP_EMAIL');
		$this->load->library('Mailer');
		$ok = $this->mailer->send($to, 'Kiểm tra cấu hình email - '.shop_name(), 'reset_password', array('customer' => array('fullname' => $this->user['fullname']), 'link' => base_url()));
		$this->session->set_flashdata($ok ? 'success' : 'error', $ok ? 'Đã gửi email thử tới '.$to : 'Gửi thất bại: '.mb_substr($this->mailer->last_error, 0, 200));
		redirect('admin/configuration/update');
	}
}
