<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Voucher / mã giảm giá (bảng db_discount)
 *  - type = 'fixed'   : giảm cố định `discount` VNĐ
 *  - type = 'percent' : giảm `discount`% giá trị tiền hàng, tối đa `max_discount` VNĐ (0 = không giới hạn)
 *  - payment_limit    : giá trị đơn hàng tối thiểu
 *  - limit_number / number_used : số lượt sử dụng
 *  - start_date / expiration_date : thời gian hiệu lực (expiration_date là ngày cuối cùng còn dùng được)
 */
class Mvoucher extends CI_Model {

	protected $table = 'db_discount';

	public function find($id)
	{
		return $this->db->where('id', (int) $id)->get($this->table)->row_array();
	}

	public function find_code($code)
	{
		return $this->db->where('code', trim($code))->where('trash', 1)->limit(1)->get($this->table)->row_array();
	}

	/** Trạng thái hiển thị: active | scheduled | expired | used_up | disabled */
	public function state($v)
	{
		$today = date('Y-m-d');
		if ((int) $v['status'] !== 1) return 'disabled';
		if ( ! empty($v['start_date']) && $v['start_date'] > $today) return 'scheduled';
		if ( ! empty($v['expiration_date']) && $v['expiration_date'] < $today) return 'expired';
		if ((int) $v['limit_number'] > 0 && (int) $v['number_used'] >= (int) $v['limit_number']) return 'used_up';
		return 'active';
	}

	public function state_label($state)
	{
		$map = array(
			'active'    => array('Đang hiệu lực', 'success'),
			'scheduled' => array('Chưa bắt đầu', 'info'),
			'expired'   => array('Hết hạn', 'muted'),
			'used_up'   => array('Hết lượt', 'warning'),
			'disabled'  => array('Tạm tắt', 'danger'),
		);
		return isset($map[$state]) ? $map[$state] : array($state, 'muted');
	}

	/** Số tiền được giảm cho tổng tiền hàng $subtotal. */
	public function calc_discount($v, $subtotal)
	{
		$subtotal = max(0, (int) $subtotal);
		if ($v['type'] === 'percent')
		{
			$amount = (int) floor($subtotal * (int) $v['discount'] / 100);
			if ((int) $v['max_discount'] > 0) $amount = min($amount, (int) $v['max_discount']);
		}
		else
		{
			$amount = (int) $v['discount'];
		}
		return max(0, min($amount, $subtotal));
	}

	/**
	 * Kiểm tra voucher có áp dụng được không.
	 * @return array ('ok' => bool, 'message' => string, 'discount' => int, 'voucher' => array|null)
	 */
	public function check($code, $subtotal)
	{
		$code = strtoupper(trim((string) $code));
		if ($code === '') return $this->fail('Vui lòng nhập mã giảm giá.');
		$v = $this->find_code($code);
		if ( ! $v) return $this->fail('Mã giảm giá "'.e($code).'" không tồn tại.');
		switch ($this->state($v))
		{
			case 'disabled':  return $this->fail('Mã giảm giá đã ngừng áp dụng.');
			case 'scheduled': return $this->fail('Mã giảm giá có hiệu lực từ ngày '.vn_date($v['start_date'], 'd/m/Y').'.');
			case 'expired':   return $this->fail('Mã giảm giá đã hết hạn từ ngày '.vn_date($v['expiration_date'], 'd/m/Y').'.');
			case 'used_up':   return $this->fail('Mã giảm giá đã hết lượt sử dụng.');
		}
		if ((int) $v['payment_limit'] > 0 && $subtotal < (int) $v['payment_limit'])
		{
			return $this->fail('Mã chỉ áp dụng cho đơn hàng từ '.money($v['payment_limit']).' (còn thiếu '.money($v['payment_limit'] - $subtotal).').');
		}
		$discount = $this->calc_discount($v, $subtotal);
		return array('ok' => TRUE, 'message' => 'Áp dụng mã '.$v['code'].': '.voucher_label($v), 'discount' => $discount, 'voucher' => $v);
	}

	protected function fail($msg)
	{
		return array('ok' => FALSE, 'message' => $msg, 'discount' => 0, 'voucher' => NULL);
	}

	public function increase_usage($id)
	{
		$this->db->set('number_used', 'number_used + 1', FALSE)->where('id', (int) $id)->update($this->table);
	}

	public function decrease_usage($id)
	{
		$this->db->set('number_used', 'GREATEST(number_used - 1, 0)', FALSE)->where('id', (int) $id)->update($this->table);
	}

	/** Voucher công khai đang hiệu lực (hiển thị cho khách chọn nhanh ở trang thanh toán). */
	public function public_active($limit = 6)
	{
		$today = date('Y-m-d');
		return $this->db->where('trash', 1)->where('status', 1)->where('orders', 1)
			->where('expiration_date >=', $today)
			->group_start()->where('start_date IS NULL', NULL, FALSE)->or_where('start_date <=', $today)->group_end()
			->where('(limit_number = 0 OR number_used < limit_number)', NULL, FALSE)
			->order_by('payment_limit', 'asc')->limit($limit)->get($this->table)->result_array();
	}

	// ----------------- ADMIN -----------------

	protected function apply_filters($f)
	{
		$this->db->from($this->table);
		$this->db->where('trash', isset($f['trash']) ? (int) $f['trash'] : 1);
		if ( ! empty($f['q']))
		{
			$this->db->group_start()->like('code', $f['q'])->or_like('description', $f['q'])->group_end();
		}
		if ( ! empty($f['type']) && in_array($f['type'], array('fixed', 'percent')))
		{
			$this->db->where('type', $f['type']);
		}
		if ( ! empty($f['source']))
		{
			$this->db->where('orders', $f['source'] === 'auto' ? 0 : 1);
		}
		$today = date('Y-m-d');
		if ( ! empty($f['state']))
		{
			switch ($f['state'])
			{
				case 'active':
					$this->db->where('status', 1)->where('expiration_date >=', $today)
						->group_start()->where('start_date IS NULL', NULL, FALSE)->or_where('start_date <=', $today)->group_end()
						->where('(limit_number = 0 OR number_used < limit_number)', NULL, FALSE);
					break;
				case 'expired':
					$this->db->where('expiration_date <', $today);
					break;
				case 'used_up':
					$this->db->where('limit_number >', 0)->where('number_used >= limit_number', NULL, FALSE);
					break;
				case 'disabled':
					$this->db->where('status', 0);
					break;
				case 'scheduled':
					$this->db->where('start_date >', $today);
					break;
			}
		}
	}

	public function admin_list($f, $limit, $offset)
	{
		$this->apply_filters($f);
		$this->db->order_by('orders', 'desc')->order_by('id', 'desc')->limit($limit, $offset);
		return $this->db->get()->result_array();
	}

	public function admin_count($f)
	{
		$this->apply_filters($f);
		return $this->db->count_all_results();
	}

	public function stats()
	{
		$today = date('Y-m-d');
		$row = $this->db->query("SELECT
			SUM(trash = 1) AS total,
			SUM(trash = 1 AND status = 1 AND expiration_date >= ? AND (start_date IS NULL OR start_date <= ?) AND (limit_number = 0 OR number_used < limit_number)) AS active,
			SUM(trash = 1 AND type = 'percent') AS percent,
			SUM(trash = 1 AND type = 'fixed') AS fixed,
			SUM(CASE WHEN trash = 1 THEN number_used ELSE 0 END) AS used
			FROM db_discount", array($today, $today))->row_array();
		$row['saved'] = (int) $this->db->query("SELECT COALESCE(SUM(coupon),0) s FROM db_order WHERE trash = 1 AND status NOT IN (3,4) AND coupon > 0")->row()->s;
		return $row;
	}

	/** Thống kê sử dụng của 1 voucher từ đơn hàng */
	public function usage_orders($id, $limit = 10)
	{
		return $this->db->where('discount_id', (int) $id)->where('trash', 1)
			->order_by('orderdate', 'desc')->limit($limit)->get('db_order')->result_array();
	}

	public function insert($data)
	{
		$this->db->insert($this->table, $data);
		return $this->db->insert_id();
	}

	public function update($id, $data)
	{
		$this->db->where('id', (int) $id)->update($this->table, $data);
	}

	public function delete($id)
	{
		$this->db->where('id', (int) $id)->delete($this->table);
	}

	public function code_exists($code, $except_id = 0)
	{
		return $this->db->where('code', $code)->where('id !=', (int) $except_id)->count_all_results($this->table) > 0;
	}
}
