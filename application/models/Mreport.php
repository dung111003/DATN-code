<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Số liệu thống kê cho Dashboard & Báo cáo.
 *  - Doanh thu   : tổng tiền các đơn ĐÃ THANH TOÁN (payment_status = 1), tính theo ngày đặt hàng.
 *  - Đơn hợp lệ  : đơn không bị hủy và không phải đơn VNPAY chưa thanh toán.
 */
class Mreport extends CI_Model {

	const PAID = 'o.payment_status = 1';
	const VALID = 'o.status NOT IN (3,4) AND NOT (o.payment_type = 1 AND o.payment_status <> 1)';

	/** Chuẩn hóa khoảng thời gian từ GET: range = today|7d|30d|this_month|last_month|this_year|custom */
	public function resolve_range($range, $from = NULL, $to = NULL)
	{
		$today = date('Y-m-d');
		switch ($range)
		{
			case 'today':      $f = $today; $t = $today; $label = 'Hôm nay'; break;
			case '7d':         $f = date('Y-m-d', strtotime('-6 days')); $t = $today; $label = '7 ngày qua'; break;
			case 'this_month': $f = date('Y-m-01'); $t = $today; $label = 'Tháng này'; break;
			case 'last_month': $f = date('Y-m-01', strtotime('first day of last month')); $t = date('Y-m-t', strtotime('last day of last month')); $label = 'Tháng trước'; break;
			case 'this_year':  $f = date('Y-01-01'); $t = $today; $label = 'Năm '.date('Y'); break;
			case '12m':        $f = date('Y-m-01', strtotime('-11 months')); $t = $today; $label = '12 tháng gần nhất'; break;
			case 'custom':
				$f = $this->valid_date($from) ?: date('Y-m-d', strtotime('-29 days'));
				$t = $this->valid_date($to) ?: $today;
				if ($f > $t) { $tmp = $f; $f = $t; $t = $tmp; }
				$label = date('d/m/Y', strtotime($f)).' - '.date('d/m/Y', strtotime($t));
				break;
			default:           $range = '30d'; $f = date('Y-m-d', strtotime('-29 days')); $t = $today; $label = '30 ngày qua';
		}
		$days = (int) round((strtotime($t) - strtotime($f)) / 86400) + 1;
		return array(
			'range' => $range, 'from' => $f, 'to' => $t, 'label' => $label, 'days' => $days,
			'prev_from' => date('Y-m-d', strtotime($f.' -'.$days.' days')),
			'prev_to'   => date('Y-m-d', strtotime($f.' -1 day')),
			'group'     => $days > 62 ? 'month' : 'day',
		);
	}

	protected function valid_date($d)
	{
		return ($d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d)) ? $d : NULL;
	}

	protected function between($from, $to)
	{
		return array($from.' 00:00:00', $to.' 23:59:59');
	}

	public function kpis($from, $to)
	{
		$b = $this->between($from, $to);
		$row = $this->db->query('SELECT
				COUNT(*) AS orders_total,
				SUM('.self::VALID.') AS orders_valid,
				SUM(o.status IN (3,4)) AS orders_cancel,
				SUM(o.status = 2) AS orders_done,
				SUM(o.status = 0 AND NOT (o.payment_type = 1 AND o.payment_status <> 1)) AS orders_pending,
				SUM(o.status = 0 AND o.payment_type = 1 AND o.payment_status <> 1) AS await_pay,
				SUM('.self::PAID.') AS orders_paid,
				COALESCE(SUM(CASE WHEN '.self::PAID.' THEN o.money END), 0) AS revenue,
				COALESCE(SUM(CASE WHEN '.self::VALID.' AND o.payment_status <> 1 THEN o.money END), 0) AS unpaid_value,
				COALESCE(SUM(CASE WHEN '.self::PAID.' THEN o.coupon END), 0) AS discount,
				COALESCE(SUM(CASE WHEN '.self::PAID.' THEN o.price_ship END), 0) AS shipping,
				COALESCE(SUM(CASE WHEN '.self::PAID.' AND o.payment_type = 1 THEN o.money END), 0) AS revenue_vnpay,
				COALESCE(SUM(CASE WHEN '.self::PAID.' AND o.payment_type = 2 THEN o.money END), 0) AS revenue_cod,
				COUNT(DISTINCT o.customerid) AS buyers
			FROM db_order o WHERE o.trash = 1 AND o.orderdate BETWEEN ? AND ?', $b)->row_array();
		$row = array_map('intval', $row);
		$row['items_sold'] = (int) $this->db->query('SELECT COALESCE(SUM(d.count),0) n FROM db_orderdetail d JOIN db_order o ON o.id = d.orderid
			WHERE o.trash = 1 AND '.self::PAID.' AND o.orderdate BETWEEN ? AND ?', $b)->row()->n;
		$row['new_customers'] = (int) $this->db->query('SELECT COUNT(*) n FROM db_customer WHERE trash = 1 AND created BETWEEN ? AND ?', $b)->row()->n;
		$row['aov'] = $row['orders_paid'] ? (int) round($row['revenue'] / $row['orders_paid']) : 0;
		$row['cancel_rate'] = $row['orders_total'] ? round($row['orders_cancel'] * 100 / $row['orders_total'], 1) : 0;
		$row['success_rate'] = $row['orders_total'] ? round($row['orders_done'] * 100 / $row['orders_total'], 1) : 0;
		return $row;
	}

	/** % thay đổi so với kỳ trước */
	public static function delta($cur, $prev)
	{
		if ((float) $prev == 0) return $cur > 0 ? 100 : 0;
		return round(($cur - $prev) * 100 / $prev, 1);
	}

	/** Chuỗi doanh thu / đơn hàng theo ngày hoặc tháng (đủ các mốc, kể cả mốc = 0) */
	public function series($from, $to, $group = 'day')
	{
		$fmt = $group === 'month' ? '%Y-%m' : '%Y-%m-%d';
		$b = $this->between($from, $to);
		$rows = $this->db->query("SELECT DATE_FORMAT(o.orderdate, '$fmt') k,
				COUNT(*) orders,
				SUM(".self::VALID.") valid_orders,
				COALESCE(SUM(CASE WHEN ".self::PAID." THEN o.money END),0) revenue,
				SUM(o.status IN (3,4)) cancelled
			FROM db_order o WHERE o.trash = 1 AND o.orderdate BETWEEN ? AND ? GROUP BY k", $b)->result_array();
		$items = $this->db->query("SELECT DATE_FORMAT(o.orderdate, '$fmt') k, SUM(d.count) n
			FROM db_orderdetail d JOIN db_order o ON o.id = d.orderid
			WHERE o.trash = 1 AND ".self::PAID." AND o.orderdate BETWEEN ? AND ? GROUP BY k", $b)->result_array();
		$map = array();
		foreach ($rows as $r) $map[$r['k']] = $r;
		$imap = array();
		foreach ($items as $r) $imap[$r['k']] = (int) $r['n'];

		$out = array();
		$cur = strtotime($group === 'month' ? date('Y-m-01', strtotime($from)) : $from);
		$end = strtotime($to);
		while ($cur <= $end)
		{
			$k = date($group === 'month' ? 'Y-m' : 'Y-m-d', $cur);
			$out[] = array(
				'key'          => $k,
				'label'        => $group === 'month' ? date('m/Y', $cur) : date('d/m', $cur),
				'orders'       => isset($map[$k]) ? (int) $map[$k]['orders'] : 0,
				'valid_orders' => isset($map[$k]) ? (int) $map[$k]['valid_orders'] : 0,
				'cancelled'    => isset($map[$k]) ? (int) $map[$k]['cancelled'] : 0,
				'revenue'      => isset($map[$k]) ? (int) $map[$k]['revenue'] : 0,
				'items'        => isset($imap[$k]) ? $imap[$k] : 0,
			);
			$cur = strtotime($group === 'month' ? '+1 month' : '+1 day', $cur);
		}
		return $out;
	}

	public function status_breakdown($from, $to)
	{
		$rows = $this->db->query('SELECT o.status, COUNT(*) n, COALESCE(SUM(o.money),0) total FROM db_order o
			WHERE o.trash = 1 AND o.orderdate BETWEEN ? AND ? GROUP BY o.status ORDER BY o.status', $this->between($from, $to))->result_array();
		$out = array();
		foreach (order_status_list() as $k => $s) $out[$k] = array('label' => $s['label'], 'n' => 0, 'total' => 0);
		foreach ($rows as $r) { $out[(int) $r['status']]['n'] = (int) $r['n']; $out[(int) $r['status']]['total'] = (int) $r['total']; }
		return $out;
	}

	public function payment_breakdown($from, $to)
	{
		return $this->db->query('SELECT o.payment_type, o.payment_status, COUNT(*) n, COALESCE(SUM(o.money),0) total FROM db_order o
			WHERE o.trash = 1 AND o.orderdate BETWEEN ? AND ? GROUP BY o.payment_type, o.payment_status', $this->between($from, $to))->result_array();
	}

	public function top_products($from, $to, $limit = 10)
	{
		return $this->db->query('SELECT p.id, COALESCE(p.name, CONCAT("#", d.productid)) name, p.avatar, c.name category,
				SUM(d.count) qty, SUM(d.count * d.price) revenue, COUNT(DISTINCT o.id) orders
			FROM db_orderdetail d JOIN db_order o ON o.id = d.orderid
			LEFT JOIN db_product p ON p.id = d.productid LEFT JOIN db_category c ON c.id = p.catid
			WHERE o.trash = 1 AND '.self::PAID.' AND o.orderdate BETWEEN ? AND ?
			GROUP BY d.productid ORDER BY revenue DESC LIMIT '.(int) $limit, $this->between($from, $to))->result_array();
	}

	/** Doanh thu theo danh mục gốc (Điện thoại, Laptop...) */
	public function category_revenue($from, $to)
	{
		return $this->db->query('SELECT COALESCE(parent.name, c.name, "Khác") name, SUM(d.count) qty, SUM(d.count * d.price) revenue
			FROM db_orderdetail d JOIN db_order o ON o.id = d.orderid
			LEFT JOIN db_product p ON p.id = d.productid
			LEFT JOIN db_category c ON c.id = p.catid
			LEFT JOIN db_category parent ON parent.id = c.parentid AND c.parentid > 0
			WHERE o.trash = 1 AND '.self::PAID.' AND o.orderdate BETWEEN ? AND ?
			GROUP BY name ORDER BY revenue DESC', $this->between($from, $to))->result_array();
	}

	public function top_customers($from, $to, $limit = 8)
	{
		return $this->db->query('SELECT o.customerid, MAX(o.fullname) fullname, MAX(o.email) email, MAX(o.phone) phone,
				COUNT(*) orders, SUM(o.money) spent
			FROM db_order o WHERE o.trash = 1 AND '.self::PAID.' AND o.orderdate BETWEEN ? AND ?
			GROUP BY o.customerid ORDER BY spent DESC LIMIT '.(int) $limit, $this->between($from, $to))->result_array();
	}

	public function province_revenue($from, $to, $limit = 8)
	{
		return $this->db->query('SELECT COALESCE(pv.name, "Khác") name, COUNT(*) orders, SUM(o.money) revenue
			FROM db_order o LEFT JOIN db_province pv ON pv.id = o.province
			WHERE o.trash = 1 AND '.self::PAID.' AND o.orderdate BETWEEN ? AND ?
			GROUP BY o.province ORDER BY revenue DESC LIMIT '.(int) $limit, $this->between($from, $to))->result_array();
	}

	public function voucher_usage($from, $to, $limit = 8)
	{
		return $this->db->query('SELECT o.coupon_code code, COUNT(*) uses, SUM(o.coupon) discount, SUM(o.money) revenue
			FROM db_order o WHERE o.trash = 1 AND o.coupon > 0 AND o.coupon_code IS NOT NULL AND '.self::VALID.' AND o.orderdate BETWEEN ? AND ?
			GROUP BY o.coupon_code ORDER BY uses DESC LIMIT '.(int) $limit, $this->between($from, $to))->result_array();
	}

	/** Phân bố đơn theo giờ trong ngày x thứ trong tuần (heatmap) */
	public function heatmap($from, $to)
	{
		$rows = $this->db->query('SELECT WEEKDAY(o.orderdate) wd, HOUR(o.orderdate) h, COUNT(*) n FROM db_order o
			WHERE o.trash = 1 AND o.orderdate BETWEEN ? AND ? GROUP BY wd, h', $this->between($from, $to))->result_array();
		$grid = array_fill(0, 7, array_fill(0, 24, 0));
		foreach ($rows as $r) $grid[(int) $r['wd']][(int) $r['h']] = (int) $r['n'];
		return $grid;
	}

	public function low_stock($limit = 8, $threshold = 10)
	{
		return $this->db->query('SELECT p.id, p.name, p.avatar, (p.number - p.number_buy) stock, p.number_buy FROM db_product p
			WHERE p.trash = 1 AND p.status = 1 AND (p.number - p.number_buy) <= ? ORDER BY stock ASC, p.number_buy DESC LIMIT '.(int) $limit, array((int) $threshold))->result_array();
	}

	public function recent_orders($limit = 8)
	{
		return $this->db->where('trash', 1)->order_by('orderdate', 'desc')->limit($limit)->get('db_order')->result_array();
	}

	public function totals()
	{
		return array(
			'products'  => (int) $this->db->where('trash', 1)->where('status', 1)->count_all_results('db_product'),
			'customers' => (int) $this->db->where('trash', 1)->count_all_results('db_customer'),
			'members'   => (int) $this->db->where('trash', 1)->where('username !=', '')->count_all_results('db_customer'),
			'reviews'   => (int) $this->db->where('status', 1)->count_all_results('db_review'),
			'rating'    => (float) $this->db->query('SELECT COALESCE(ROUND(AVG(rating),2),0) r FROM db_review WHERE status = 1')->row()->r,
			'stock_value' => (int) $this->db->query('SELECT COALESCE(SUM((number - number_buy) * (CASE WHEN price_sale > 0 THEN price_sale ELSE price END)),0) v FROM db_product WHERE trash = 1 AND number > number_buy')->row()->v,
		);
	}

	/** Danh sách đơn hàng chi tiết trong kỳ (cho file Excel) */
	public function orders_in_range($from, $to)
	{
		return $this->db->query('SELECT o.*, pv.name province_name, (SELECT SUM(d.count) FROM db_orderdetail d WHERE d.orderid = o.id) qty
			FROM db_order o LEFT JOIN db_province pv ON pv.id = o.province
			WHERE o.trash = 1 AND o.orderdate BETWEEN ? AND ? ORDER BY o.orderdate DESC', $this->between($from, $to))->result_array();
	}
}
