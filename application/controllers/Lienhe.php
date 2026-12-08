<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lienhe extends CI_Controller {

	function __construct()
	{
		parent::__construct();
		$this->data['com'] = 'lienhe';
		$this->load->model('frontend/Mcontact');
	}

	public function index()
	{
		$this->form_validation->set_rules('fullname', 'Họ và tên', 'trim|required|max_length[80]');
		$this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email');
		$this->form_validation->set_rules('phone', 'Số điện thoại', 'trim|required|max_length[15]');
		$this->form_validation->set_rules('title', 'Tiêu đề', 'trim|required|max_length[255]');
		$this->form_validation->set_rules('content', 'Nội dung', 'trim|required|max_length[255]');
		if ($this->form_validation->run() === TRUE)
		{
			$this->Mcontact->contact_insert(array(
				'fullname'   => $this->input->post('fullname', TRUE),
				'email'      => $this->input->post('email', TRUE),
				'phone'      => $this->input->post('phone', TRUE),
				'title'      => $this->input->post('title', TRUE),
				'content'    => $this->input->post('content', TRUE),
				'created_at' => date('Y-m-d H:i:s'),
				'status'     => 0,
				'trash'      => 1,
			));
			$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Cảm ơn bạn! Tin nhắn đã được gửi, chúng tôi sẽ phản hồi sớm nhất.'));
			redirect('lien-he');
		}
		$this->data['title'] = 'Liên hệ - '.shop_name();
		$this->data['view'] = 'index';
		$this->load->view('frontend/layout', $this->data);
	}
}
