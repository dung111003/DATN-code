<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dangnhap extends CI_Controller {

	function __construct()
	{
		parent::__construct();
		$this->load->model('frontend/Mcustomer');
		$this->data['com'] = 'dangnhap';
	}

	public function dangnhap()
	{
		if ($this->session->userdata('sessionKhachHang')) redirect('thong-tin-khach-hang');
		$this->form_validation->set_rules('username', 'Tài khoản', 'trim|required');
		$this->form_validation->set_rules('password', 'Mật khẩu', 'required');
		if ($this->form_validation->run() === TRUE)
		{
			$username = $this->input->post('username');
			$row = $this->db->group_start()->where('username', $username)->or_where('email', $username)->group_end()
				->where('username !=', '')->where('password', md5($this->input->post('password')))
				->where('trash', 1)->limit(1)->get('db_customer')->row_array();
			if ($row)
			{
				if ((int) $row['status'] !== 1)
				{
					$this->data['error'] = 'Tài khoản của bạn đang bị khóa, vui lòng liên hệ cửa hàng.';
				}
				else
				{
					$this->session->set_userdata(array(
						'sessionKhachHang'      => $row,
						'id'                    => $row['id'],
						'email'                 => $row['email'],
						'username'              => $row['username'],
						'sessionKhachHang_name' => $row['fullname'],
					));
					$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Xin chào '.$row['fullname'].', đăng nhập thành công!'));
					redirect($this->session->userdata('cart') ? 'gio-hang' : 'thong-tin-khach-hang');
				}
			}
			else
			{
				$this->data['error'] = 'Tài khoản hoặc mật khẩu không chính xác.';
			}
		}
		$this->data['title'] = 'Đăng nhập - '.shop_name();
		$this->data['view'] = 'dangnhap';
		$this->load->view('frontend/layout', $this->data);
	}

	public function dangxuat()
	{
		$this->session->unset_userdata(array('email', 'fullname', 'id', 'username', 'sessionKhachHang', 'sessionKhachHang_name', 'coupon_code', 'my_orders'));
		redirect('trang-chu');
	}

	public function dangky()
	{
		if ($this->session->userdata('sessionKhachHang')) redirect('thong-tin-khach-hang');
		$this->form_validation->set_rules('name', 'Họ và tên', 'trim|required|min_length[3]|max_length[100]');
		$this->form_validation->set_rules('username', 'Tên đăng nhập', 'trim|required|min_length[6]|max_length[32]|alpha_dash|callback_username_free');
		$this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email|callback_email_free');
		$this->form_validation->set_rules('phone', 'Số điện thoại', array('trim', 'required', 'regex_match[/^(0|\+84)[0-9]{9,10}$/]'), array('regex_match' => 'Số điện thoại không hợp lệ.'));
		$this->form_validation->set_rules('password', 'Mật khẩu', 'required|min_length[6]|max_length[32]');
		$this->form_validation->set_rules('re_password', 'Nhập lại mật khẩu', 'required|matches[password]');

		if ($this->form_validation->run() === TRUE)
		{
			$email = strtolower($this->input->post('email', TRUE));
			$data = array(
				'username' => $this->input->post('username', TRUE),
				'fullname' => $this->input->post('name', TRUE),
				'email'    => $email,
				'phone'    => $this->input->post('phone', TRUE),
				'password' => md5($this->input->post('password')),
				'created'  => date('Y-m-d H:i:s'),
				'status'   => 1,
				'trash'    => 1,
			);
			// Khách vãng lai đã từng mua hàng bằng email này -> nâng cấp thành thành viên
			$guest = $this->db->where('email', $email)->where('username', '')->get('db_customer')->row_array();
			if ($guest)
			{
				$this->db->where('id', $guest['id'])->update('db_customer', $data);
			}
			else
			{
				$this->db->insert('db_customer', $data);
			}

			// Quà thành viên mới: voucher giảm 10% tối đa 200.000đ, hạn 30 ngày
			$this->load->helper('string');
			$this->load->model('Mvoucher');
			$voucher = array(
				'code'            => 'NEW'.strtoupper(random_string('alnum', 7)),
				'type'            => 'percent',
				'discount'        => 10,
				'max_discount'    => 200000,
				'limit_number'    => 1,
				'number_used'     => 0,
				'payment_limit'   => 500000,
				'start_date'      => date('Y-m-d'),
				'expiration_date' => date('Y-m-d', strtotime('+30 days')),
				'description'     => 'Quà tặng thành viên mới: '.$data['username'],
				'created'         => date('Y-m-d'),
				'orders'          => 0,
				'trash'           => 1,
				'status'          => 1,
			);
			$this->Mvoucher->insert($voucher);
			$this->load->library('Mailer');
			$this->mailer->send($email, 'Chào mừng bạn đến với '.shop_name().' - Quà tặng thành viên mới', 'welcome', array('customer' => $data, 'voucher' => $voucher));

			$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Đăng ký thành công! Mã giảm giá thành viên mới đã được gửi tới email của bạn.'));
			redirect('dang-nhap');
		}
		$this->data['title'] = 'Đăng ký tài khoản - '.shop_name();
		$this->data['view'] = 'dangky';
		$this->load->view('frontend/layout', $this->data);
	}

	public function username_free($username)
	{
		if ($this->db->where('username', $username)->count_all_results('db_customer') > 0)
		{
			$this->form_validation->set_message('username_free', 'Tên đăng nhập đã được sử dụng.');
			return FALSE;
		}
		return TRUE;
	}

	public function email_free($email)
	{
		if ($this->db->where('email', $email)->where('username !=', '')->count_all_results('db_customer') > 0)
		{
			$this->form_validation->set_message('email_free', 'Email đã được đăng ký tài khoản.');
			return FALSE;
		}
		return TRUE;
	}

	/** Quên mật khẩu: gửi liên kết có token, hiệu lực 60 phút */
	public function forget_password()
	{
		$this->form_validation->set_rules('email', 'Email', 'trim|required|valid_email');
		if ($this->form_validation->run() === TRUE)
		{
			$email = $this->input->post('email');
			$row = $this->db->where('email', $email)->where('username !=', '')->where('trash', 1)->get('db_customer')->row_array();
			if ($row)
			{
				$token = bin2hex(random_bytes(24));
				$this->db->where('id', $row['id'])->update('db_customer', array('reset_token' => hash('sha256', $token), 'reset_expires' => date('Y-m-d H:i:s', time() + 3600)));
				$this->load->library('Mailer');
				$this->mailer->send($row['email'], 'Đặt lại mật khẩu - '.shop_name(), 'reset_password', array('customer' => $row, 'link' => base_url('dat-lai-mat-khau/'.$token)));
			}
			// Luôn trả lời giống nhau để không lộ email nào đã đăng ký
			$this->data['success'] = 'Nếu email tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu. Vui lòng kiểm tra hộp thư (kể cả mục Spam).';
		}
		$this->data['title'] = 'Quên mật khẩu - '.shop_name();
		$this->data['view'] = 'forget_password';
		$this->load->view('frontend/layout', $this->data);
	}

	public function reset_password_new($token = '')
	{
		$row = NULL;
		if (preg_match('/^[a-f0-9]{48}$/', $token))
		{
			$row = $this->db->where('reset_token', hash('sha256', $token))->where('reset_expires >=', date('Y-m-d H:i:s'))->get('db_customer')->row_array();
		}
		if ( ! $row)
		{
			$this->data['error'] = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Vui lòng yêu cầu lại.';
		}
		else
		{
			$this->form_validation->set_rules('password', 'Mật khẩu', 'required|min_length[6]|max_length[32]');
			$this->form_validation->set_rules('re_password', 'Nhập lại mật khẩu', 'required|matches[password]');
			if ($this->form_validation->run() === TRUE)
			{
				$this->db->where('id', $row['id'])->update('db_customer', array('password' => md5($this->input->post('password')), 'reset_token' => NULL, 'reset_expires' => NULL));
				$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Đổi mật khẩu thành công, vui lòng đăng nhập lại.'));
				redirect('dang-nhap');
			}
		}
		$this->data['row'] = $row;
		$this->data['token'] = $token;
		$this->data['title'] = 'Đặt lại mật khẩu - '.shop_name();
		$this->data['view'] = 'reset_password_new';
		$this->load->view('frontend/layout', $this->data);
	}
}
