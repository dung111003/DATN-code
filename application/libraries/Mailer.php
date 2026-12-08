<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Gửi email HTML qua SMTP (cấu hình trong .env).
 * Template nằm trong application/views/emails/, được bọc bởi emails/layout.php.
 * Ảnh (logo, ảnh sản phẩm) được đính kèm inline (cid) để hiển thị cả khi website chạy localhost.
 */
class Mailer {

	protected $CI;
	public $last_error = '';

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->library('email');
	}

	protected function config()
	{
		$crypto = strtolower((string) env('MAIL_ENCRYPTION', 'tls'));
		return array(
			'protocol'     => 'smtp',
			'smtp_host'    => env('MAIL_HOST', 'smtp.gmail.com'),
			'smtp_port'    => (int) env('MAIL_PORT', 587),
			'smtp_user'    => env('MAIL_USERNAME'),
			'smtp_pass'    => env('MAIL_PASSWORD'),
			'smtp_crypto'  => in_array($crypto, array('tls', 'ssl')) ? $crypto : '',
			'smtp_timeout' => 15,
			'charset'      => 'utf-8',
			'newline'      => "\r\n",
			'crlf'         => "\r\n",
			'mailtype'     => 'html',
			'wordwrap'     => FALSE,
			'validate'     => TRUE,
		);
	}

	/**
	 * @param string $to       Email người nhận
	 * @param string $subject  Tiêu đề
	 * @param string $view     Tên template trong views/emails (vd: 'order')
	 * @param array  $data     Dữ liệu cho template
	 * @param array  $images   Ảnh inline: array('key' => 'đường dẫn tuyệt đối')
	 */
	public function send($to, $subject, $view, array $data = array(), array $images = array())
	{
		$this->last_error = '';
		if ( ! filter_var($to, FILTER_VALIDATE_EMAIL))
		{
			$this->last_error = 'Email người nhận không hợp lệ: '.$to;
			$this->log($this->last_error);
			return FALSE;
		}
		if ( ! env('MAIL_USERNAME') || ! env('MAIL_PASSWORD'))
		{
			$this->last_error = 'Chưa cấu hình MAIL_USERNAME / MAIL_PASSWORD trong .env';
			$this->log($this->last_error);
			return FALSE;
		}

		$email = $this->CI->email;
		$email->clear(TRUE);
		$email->initialize($this->config());
		$email->from(env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME')), env('MAIL_FROM_NAME', shop_name()));
		if (env('SHOP_EMAIL')) $email->reply_to(env('SHOP_EMAIL'), shop_name());
		$email->to($to);
		$email->subject($subject);

		// Ảnh inline
		$images = array_merge(array('logo' => FCPATH.'public/images/loho3.png'), $images);
		$cid = array();
		foreach ($images as $key => $path)
		{
			if ($path && is_file($path) && filesize($path) < 400 * 1024)
			{
				$email->attach($path, 'inline');
				$cid[$key] = 'cid:'.$email->attachment_cid($path);
			}
		}

		$data['cid'] = $cid;
		$data['subject'] = $subject;
		$data['content'] = $this->CI->load->view('emails/'.$view, $data, TRUE);
		$html = $this->CI->load->view('emails/layout', $data, TRUE);
		$email->message($html);
		$email->set_alt_message(trim(html_entity_decode(strip_tags(preg_replace('/<(style|head)[^>]*>.*?<\/\1>/si', '', $html)), ENT_QUOTES, 'UTF-8')));

		// Lưu bản xem trước để kiểm tra giao diện (application/logs/mail_last.html)
		@file_put_contents(APPPATH.'logs/mail_last.html', preg_replace('/src="cid:[^"]+"/', 'src="'.base_url('public/images/loho3.png').'"', $html));

		$ok = $email->send(FALSE);
		if ( ! $ok)
		{
			$this->last_error = strip_tags($email->print_debugger(array('headers')));
			$this->log('Gửi mail tới '.$to.' thất bại: '.$this->last_error);
		}
		else
		{
			$this->log('Đã gửi "'.$subject.'" tới '.$to);
		}
		return $ok;
	}

	protected function log($msg)
	{
		@file_put_contents(APPPATH.'logs/mail-'.date('Y-m-d').'.log', '['.date('H:i:s').'] '.$msg.PHP_EOL, FILE_APPEND);
	}
}
