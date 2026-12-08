<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tích hợp cổng thanh toán VNPAY (phiên bản API 2.1.0) - môi trường sandbox.
 * Cấu hình đọc từ .env: VNPAY_TMN_CODE, VNPAY_HASH_SECRET, VNPAY_URL
 */
class Vnpay {

	protected $tmn_code;
	protected $hash_secret;
	protected $pay_url;

	public function __construct()
	{
		$this->tmn_code    = env('VNPAY_TMN_CODE');
		$this->hash_secret = env('VNPAY_HASH_SECRET');
		$this->pay_url     = env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
	}

	public function is_configured()
	{
		return $this->tmn_code && $this->hash_secret;
	}

	public function return_url()
	{
		return base_url('thanh-toan/vnpay-return');
	}

	/**
	 * Tạo URL chuyển hướng sang VNPAY.
	 * @param string $txn_ref  Mã giao dịch duy nhất
	 * @param int    $amount   Số tiền VNĐ
	 */
	public function create_payment_url($txn_ref, $amount, $order_info, $bank_code = '')
	{
		$input = array(
			'vnp_Version'    => '2.1.0',
			'vnp_TmnCode'    => $this->tmn_code,
			'vnp_Amount'     => (int) round($amount) * 100,
			'vnp_Command'    => 'pay',
			'vnp_CreateDate' => date('YmdHis'),
			'vnp_ExpireDate' => date('YmdHis', time() + 15 * 60),
			'vnp_CurrCode'   => 'VND',
			'vnp_IpAddr'     => client_ip(),
			'vnp_Locale'     => 'vn',
			'vnp_OrderInfo'  => $this->clean_info($order_info),
			'vnp_OrderType'  => 'other',
			'vnp_ReturnUrl'  => $this->return_url(),
			'vnp_TxnRef'     => $txn_ref,
		);
		if ($bank_code !== '')
		{
			$input['vnp_BankCode'] = $bank_code;
		}
		ksort($input);
		$query = $this->build_query($input);
		$hash = hash_hmac('sha512', $query, $this->hash_secret);
		return $this->pay_url.'?'.$query.'&vnp_SecureHash='.$hash;
	}

	/** Kiểm tra chữ ký dữ liệu VNPAY trả về (return URL hoặc IPN). */
	public function verify(array $params)
	{
		if (empty($params['vnp_SecureHash'])) return FALSE;
		$secure = $params['vnp_SecureHash'];
		$data = array();
		foreach ($params as $k => $v)
		{
			if (strpos($k, 'vnp_') === 0 && $k !== 'vnp_SecureHash' && $k !== 'vnp_SecureHashType')
			{
				$data[$k] = $v;
			}
		}
		ksort($data);
		$hash = hash_hmac('sha512', $this->build_query($data), $this->hash_secret);
		return hash_equals(strtolower($hash), strtolower($secure));
	}

	public function is_success(array $params)
	{
		return isset($params['vnp_ResponseCode']) && $params['vnp_ResponseCode'] === '00'
			&& ( ! isset($params['vnp_TransactionStatus']) || $params['vnp_TransactionStatus'] === '00');
	}

	public function response_message($code)
	{
		$map = array(
			'00' => 'Giao dịch thành công',
			'07' => 'Trừ tiền thành công. Giao dịch bị nghi ngờ (liên quan tới lừa đảo, giao dịch bất thường).',
			'09' => 'Thẻ/Tài khoản chưa đăng ký dịch vụ InternetBanking tại ngân hàng.',
			'10' => 'Xác thực thông tin thẻ/tài khoản không đúng quá 3 lần.',
			'11' => 'Đã hết hạn chờ thanh toán. Xin quý khách vui lòng thực hiện lại giao dịch.',
			'12' => 'Thẻ/Tài khoản bị khóa.',
			'13' => 'Nhập sai mật khẩu xác thực giao dịch (OTP).',
			'24' => 'Khách hàng đã hủy giao dịch.',
			'51' => 'Tài khoản không đủ số dư để thực hiện giao dịch.',
			'65' => 'Tài khoản đã vượt quá hạn mức giao dịch trong ngày.',
			'75' => 'Ngân hàng thanh toán đang bảo trì.',
			'79' => 'Nhập sai mật khẩu thanh toán quá số lần quy định.',
			'97' => 'Chữ ký không hợp lệ.',
			'99' => 'Lỗi không xác định.',
		);
		return isset($map[$code]) ? $map[$code] : 'Giao dịch không thành công (mã '.$code.').';
	}

	protected function build_query(array $data)
	{
		$parts = array();
		foreach ($data as $k => $v)
		{
			$parts[] = urlencode($k).'='.urlencode($v);
		}
		return implode('&', $parts);
	}

	/** VNPAY khuyến nghị nội dung không dấu, không ký tự đặc biệt. */
	protected function clean_info($text)
	{
		$CI =& get_instance();
		$CI->load->library('alias');
		$text = $CI->alias->str_alias($text);
		$text = str_replace('-', ' ', $text);
		return substr(preg_replace('/[^A-Za-z0-9 ]/', '', $text), 0, 250);
	}
}
