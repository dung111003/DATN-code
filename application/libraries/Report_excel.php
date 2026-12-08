<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dựng các file Excel báo cáo đã định dạng (dùng Xlsx_writer).
 */
class Report_excel {

	protected $CI;
	/** @var Xlsx_writer */
	protected $x;
	protected $s = array();

	const RED = 'D70018';
	const DARK = '0F172A';

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->library('Xlsx_writer');
	}

	protected function init($title)
	{
		$this->x = new Xlsx_writer();
		$this->x->title = $title;
		$this->x->author = shop_name();
		$x = $this->x;
		$b = array('border' => 'thin', 'border_color' => 'E2E8F0');
		$this->s = array(
			'brand'     => $x->style(array('bold' => TRUE, 'size' => 20, 'color' => 'FFFFFF', 'fill' => self::RED, 'valign' => 'center', 'indent' => 1)),
			'brand_sub' => $x->style(array('size' => 10, 'color' => 'FFE4E6', 'fill' => self::RED, 'indent' => 1)),
			'brand_r'   => $x->style(array('size' => 10, 'color' => 'FFFFFF', 'fill' => self::RED, 'align' => 'right')),
			'title'     => $x->style(array('bold' => TRUE, 'size' => 15, 'color' => self::DARK)),
			'meta'      => $x->style(array('italic' => TRUE, 'size' => 9, 'color' => '64748B')),
			'section'   => $x->style(array('bold' => TRUE, 'size' => 12, 'color' => self::RED, 'border' => 'bottom_medium', 'border_color' => self::RED)),
			'section_f' => $x->style(array('border' => 'bottom_medium', 'border_color' => self::RED)),
			'kpi_lbl'   => $x->style(array('bold' => TRUE, 'size' => 9, 'color' => '64748B', 'fill' => 'F8FAFC', 'border' => 'top', 'border_color' => 'E2E8F0', 'indent' => 1)),
			'kpi_val'   => $x->style(array('bold' => TRUE, 'size' => 15, 'color' => self::DARK, 'fill' => 'F8FAFC', 'numfmt' => 'money', 'indent' => 1, 'align' => 'left')),
			'kpi_int'   => $x->style(array('bold' => TRUE, 'size' => 15, 'color' => self::DARK, 'fill' => 'F8FAFC', 'numfmt' => 'int', 'indent' => 1, 'align' => 'left')),
			'kpi_pct'   => $x->style(array('bold' => TRUE, 'size' => 15, 'color' => self::DARK, 'fill' => 'F8FAFC', 'numfmt' => '0.0%', 'indent' => 1, 'align' => 'left')),
			'kpi_sub'   => $x->style(array('size' => 9, 'color' => '64748B', 'fill' => 'F8FAFC', 'border' => 'bottom', 'border_color' => 'E2E8F0', 'indent' => 1)),
			'kpi_up'    => $x->style(array('bold' => TRUE, 'size' => 9, 'color' => '15803D', 'fill' => 'F8FAFC', 'border' => 'bottom', 'border_color' => 'E2E8F0', 'indent' => 1)),
			'kpi_down'  => $x->style(array('bold' => TRUE, 'size' => 9, 'color' => 'B91C1C', 'fill' => 'F8FAFC', 'border' => 'bottom', 'border_color' => 'E2E8F0', 'indent' => 1)),
			'th'        => $x->style(array('bold' => TRUE, 'color' => 'FFFFFF', 'fill' => self::DARK, 'border' => 'thin', 'border_color' => '334155', 'align' => 'center', 'wrap' => TRUE)),
			'td'        => $x->style($b),
			'td_c'      => $x->style($b + array('align' => 'center')),
			'td_b'      => $x->style($b + array('bold' => TRUE)),
			'td_code'   => $x->style($b + array('bold' => TRUE, 'color' => self::RED)),
			'td_wrap'   => $x->style($b + array('wrap' => TRUE)),
			'money'     => $x->style($b + array('numfmt' => 'money')),
			'money_b'   => $x->style($b + array('numfmt' => 'money', 'bold' => TRUE)),
			'int'       => $x->style($b + array('numfmt' => 'int', 'align' => 'center')),
			'pct'       => $x->style($b + array('numfmt' => '0.0%', 'align' => 'center')),
			'z_td'      => $x->style($b + array('fill' => 'F8FAFC')),
			'z_td_c'    => $x->style($b + array('fill' => 'F8FAFC', 'align' => 'center')),
			'z_td_b'    => $x->style($b + array('fill' => 'F8FAFC', 'bold' => TRUE)),
			'z_td_code' => $x->style($b + array('fill' => 'F8FAFC', 'bold' => TRUE, 'color' => self::RED)),
			'z_td_wrap' => $x->style($b + array('fill' => 'F8FAFC', 'wrap' => TRUE)),
			'z_money'   => $x->style($b + array('fill' => 'F8FAFC', 'numfmt' => 'money')),
			'z_money_b' => $x->style($b + array('fill' => 'F8FAFC', 'numfmt' => 'money', 'bold' => TRUE)),
			'z_int'     => $x->style($b + array('fill' => 'F8FAFC', 'numfmt' => 'int', 'align' => 'center')),
			'z_pct'     => $x->style($b + array('fill' => 'F8FAFC', 'numfmt' => '0.0%', 'align' => 'center')),
			'tot_lbl'   => $x->style(array('bold' => TRUE, 'color' => 'FFFFFF', 'fill' => self::RED, 'border' => 'thin', 'border_color' => self::RED, 'align' => 'right')),
			'tot_money' => $x->style(array('bold' => TRUE, 'color' => 'FFFFFF', 'fill' => self::RED, 'border' => 'thin', 'border_color' => self::RED, 'numfmt' => 'money')),
			'tot_int'   => $x->style(array('bold' => TRUE, 'color' => 'FFFFFF', 'fill' => self::RED, 'border' => 'thin', 'border_color' => self::RED, 'numfmt' => 'int', 'align' => 'center')),
			'tot_blank' => $x->style(array('fill' => self::RED, 'border' => 'thin', 'border_color' => self::RED)),
			'bar'       => $x->style($b + array('color' => self::RED, 'size' => 9)),
			'z_bar'     => $x->style($b + array('color' => self::RED, 'size' => 9, 'fill' => 'F8FAFC')),
			'foot'      => $x->style(array('italic' => TRUE, 'size' => 9, 'color' => '94A3B8')),
			'sign'      => $x->style(array('bold' => TRUE, 'align' => 'center')),
			'sign_i'    => $x->style(array('italic' => TRUE, 'size' => 9, 'color' => '64748B', 'align' => 'center')),
		);
		foreach (array('success' => array('DCFCE7', '15803D'), 'warning' => array('FEF3C7', 'B45309'), 'info' => array('DBEAFE', '1D4ED8'),
			'danger' => array('FEE2E2', 'B91C1C'), 'muted' => array('F1F5F9', '475569'), 'violet' => array('EDE9FE', '6D28D9')) as $k => $c)
		{
			$this->s['st_'.$k] = $x->style(array('bold' => TRUE, 'size' => 9, 'fill' => $c[0], 'color' => $c[1], 'border' => 'thin', 'border_color' => 'E2E8F0', 'align' => 'center'));
		}
		return $x;
	}

	/** Dải tiêu đề thương hiệu ở đầu sheet */
	protected function header($sh, $cols, $title, $subtitle)
	{
		$x = $this->x; $s = $this->s;
		$last = Xlsx_writer::col($cols - 1);
		$r = $x->row($sh, array_merge(array(array('v' => '  '.shop_name(), 's' => $s['brand'])), array_fill(0, $cols - 1, array('v' => '', 's' => $s['brand']))), 0, 34);
		$x->merge($sh, "A$r:$last$r");
		$r = $x->row($sh, array_merge(array(array('v' => '  '.env('SHOP_ADDRESS').'  ·  Hotline '.env('SHOP_HOTLINE').'  ·  '.env('SHOP_EMAIL'), 's' => $s['brand_sub'])), array_fill(0, $cols - 1, array('v' => '', 's' => $s['brand_sub']))), 0, 18);
		$x->merge($sh, "A$r:$last$r");
		$x->blank($sh, 10);
		$r = $x->row($sh, array(array('v' => $title, 's' => $s['title'])), 0, 26);
		$x->merge($sh, "A$r:$last$r");
		$r = $x->row($sh, array(array('v' => $subtitle, 's' => $s['meta'])));
		$x->merge($sh, "A$r:$last$r");
		$x->blank($sh, 8);
	}

	protected function section($sh, $cols, $text)
	{
		$x = $this->x;
		$cells = array(array('v' => $text, 's' => $this->s['section']));
		for ($i = 1; $i < $cols; $i++) $cells[] = array('v' => '', 's' => $this->s['section_f']);
		$x->row($sh, $cells, 0, 22);
		$x->blank($sh, 6);
	}

	/** Bảng dữ liệu: $cols = array(array('Tiêu đề', 'kiểu'), ...) ; kiểu: td|td_c|td_b|td_code|td_wrap|money|money_b|int|pct|bar|status */
	protected function table($sh, array $cols, array $rows, array $totals = NULL)
	{
		$x = $this->x; $s = $this->s;
		$head = array();
		foreach ($cols as $c) $head[] = $c[1] === 'skip' ? '' : array('v' => $c[0], 's' => $s['th']);
		$hr = $x->row($sh, $head, 0, 28);
		$first = $hr + 1;
		foreach ($rows as $i => $row)
		{
			$z = $i % 2 === 1 ? 'z_' : '';
			$cells = array();
			foreach (array_values($row) as $j => $v)
			{
				$type = $cols[$j][1];
				if ($type === 'skip')
				{
					$cells[] = '';
					continue;
				}
				if ($type === 'gap')
				{
					$cells[] = array('v' => '', 's' => $s[$z.'td']);
					continue;
				}
				if ($type === 'status')
				{
					$cells[] = array('v' => $v[0], 's' => $s['st_'.$v[1]]);
					continue;
				}
				$key = $z.$type;
				$cells[] = array('v' => $v, 's' => isset($s[$key]) ? $s[$key] : $s[$type]);
			}
			$x->row($sh, $cells, 0, 20);
		}
		$last = $x->current_row($sh);
		if ($totals !== NULL && $rows)
		{
			$cells = array();
			foreach ($cols as $j => $c)
			{
				$col = Xlsx_writer::col($j);
				if ($c[1] === 'skip')
				{
					$cells[] = '';
				}
				elseif (isset($totals[$j]) && $totals[$j] === 'sum')
				{
					$cells[] = array('f' => "SUM($col$first:$col$last)", 's' => $c[1] === 'int' ? $s['tot_int'] : $s['tot_money']);
				}
				elseif (isset($totals[$j]))
				{
					$cells[] = array('v' => $totals[$j], 's' => $s['tot_lbl']);
				}
				else
				{
					$cells[] = array('v' => '', 's' => $s['tot_blank']);
				}
			}
			$x->row($sh, $cells, 0, 24);
		}
		return array($hr, $last);
	}

	protected function footer($sh, $cols, $user)
	{
		$x = $this->x; $s = $this->s;
		$x->blank($sh, 14);
		$x->row($sh, array(array('v' => 'Báo cáo được xuất tự động từ hệ thống quản trị '.shop_name().' lúc '.date('H:i d/m/Y').' bởi '.$user['fullname'].'.', 's' => $s['foot'])));
		$x->blank($sh, 10);
		$sig = array_fill(0, $cols, '');
		$sig[1] = array('v' => 'Người lập báo cáo', 's' => $s['sign']);
		$sig[$cols - 2] = array('v' => 'Quản lý cửa hàng', 's' => $s['sign']);
		$x->row($sh, $sig);
		$sub = array_fill(0, $cols, '');
		$sub[1] = array('v' => '(Ký, ghi rõ họ tên)', 's' => $s['sign_i']);
		$sub[$cols - 2] = array('v' => '(Ký, đóng dấu)', 's' => $s['sign_i']);
		$x->row($sh, $sub);
		$x->blank($sh, 40);
		$name = array_fill(0, $cols, '');
		$name[1] = array('v' => $user['fullname'], 's' => $s['sign']);
		$x->row($sh, $name);
	}

	protected function status_cell($o)
	{
		$st = order_stage($o);
		return array($st[0], $st[1]);
	}

	// ======================================================================
	// Danh sách đơn hàng
	// ======================================================================
	public function orders_workbook(array $list, array $f, $user)
	{
		$x = $this->init('Danh sách đơn hàng');
		$sh = $x->add_sheet('Đơn hàng', array('widths' => array(6, 17, 17, 22, 13, 30, 7, 14, 12, 12, 15, 17, 26), 'tab' => self::RED, 'landscape' => TRUE, 'zoom' => 90));
		$cond = array();
		if ($f['q']) $cond[] = 'Từ khóa: "'.$f['q'].'"';
		if ($f['from'] || $f['to']) $cond[] = 'Thời gian: '.($f['from'] ? date('d/m/Y', strtotime($f['from'])) : '...').' - '.($f['to'] ? date('d/m/Y', strtotime($f['to'])) : '...');
		if ($f['payment_type']) $cond[] = 'Hình thức: '.payment_method($f['payment_type']);
		$this->header($sh, 13, 'DANH SÁCH ĐƠN HÀNG', 'Xuất lúc '.date('H:i d/m/Y').' · '.count($list).' đơn hàng'.($cond ? ' · '.implode(' · ', $cond) : ''));

		$rows = array();
		foreach ($list as $i => $o)
		{
			$rows[] = array($i + 1, '#'.$o['orderCode'], vn_date($o['orderdate']), $o['fullname'], $o['phone'], $o['email'],
				(int) $o['total_qty'], (int) $o['subtotal'], (int) $o['price_ship'], (int) $o['coupon'], (int) $o['money'],
				$this->status_cell($o), array((int) $o['payment_type'] === 1 ? 'Online · '.payment_status($o['payment_status']) : 'COD · '.payment_status($o['payment_status']), payment_status($o['payment_status'], 'class')));
		}
		list($hr, ) = $this->table($sh, array(
			array('STT', 'td_c'), array('Mã đơn', 'td_code'), array('Ngày đặt', 'td_c'), array('Khách hàng', 'td_b'), array('Điện thoại', 'td_c'),
			array('Email', 'td'), array('SL', 'int'), array('Tiền hàng', 'money'), array('Phí ship', 'money'), array('Giảm giá', 'money'),
			array('Thành tiền', 'money_b'), array('Trạng thái', 'status'), array('Thanh toán', 'status'),
		), $rows, array(6 => 'sum', 7 => 'sum', 8 => 'sum', 9 => 'sum', 10 => 'sum', 0 => 'TỔNG CỘNG'));
		$x->merge($sh, 'A'.($x->current_row($sh)).':F'.($x->current_row($sh)));
		$this->fix_sheet($sh, 'A'.($hr + 1), 'A'.$hr.':M'.($hr + count($rows)));
		$this->footer($sh, 13, $user);
		return $x;
	}

	// ======================================================================
	// Danh sách sản phẩm / tồn kho
	// ======================================================================
	public function products_workbook(array $list, $user)
	{
		$x = $this->init('Danh sách sản phẩm');
		$sh = $x->add_sheet('Sản phẩm', array('widths' => array(6, 10, 54, 16, 18, 14, 9, 14, 10, 10, 10, 18, 14), 'tab' => self::RED, 'landscape' => TRUE, 'zoom' => 90));
		$this->header($sh, 13, 'DANH SÁCH SẢN PHẨM & TỒN KHO', 'Xuất lúc '.date('H:i d/m/Y').' · '.count($list).' sản phẩm');
		$rows = array();
		foreach ($list as $i => $p)
		{
			$stock = (int) $p['stock'];
			$rows[] = array($i + 1, 'SP'.str_pad($p['id'], 4, '0', STR_PAD_LEFT), $p['name'], (string) $p['category_name'], (string) $p['producer_name'],
				(int) $p['price'], (int) $p['sale'] / 100, (int) $p['final_price'], (int) $p['number'], (int) $p['number_buy'], $stock,
				(int) $p['final_price'] * max(0, $stock),
				$stock <= 0 ? array('Hết hàng', 'danger') : ($stock <= 10 ? array('Sắp hết', 'warning') : array('Còn hàng', 'success')));
		}
		list($hr) = $this->table($sh, array(array('STT', 'td_c'), array('Mã SP', 'td_code'), array('Tên sản phẩm', 'td_b'), array('Danh mục', 'td'), array('Nhà cung cấp', 'td'),
			array('Giá gốc', 'money'), array('Giảm', 'pct'), array('Giá bán', 'money_b'), array('Đã nhập', 'int'), array('Đã bán', 'int'), array('Tồn kho', 'int'), array('Giá trị tồn', 'money'), array('Tình trạng', 'status')),
			$rows, array(0 => 'TỔNG', 8 => 'sum', 9 => 'sum', 10 => 'sum', 11 => 'sum'));
		$this->fix_sheet($sh, 'D'.($hr + 1), 'A'.$hr.':M'.($hr + count($rows)));
		$this->footer($sh, 13, $user);
		return $x;
	}

	// ======================================================================
	// Danh sách khách hàng
	// ======================================================================
	public function customers_workbook(array $list, $user)
	{
		$x = $this->init('Danh sách khách hàng');
		$sh = $x->add_sheet('Khách hàng', array('widths' => array(6, 10, 26, 18, 32, 14, 34, 14, 10, 18, 16), 'tab' => '6250D6', 'landscape' => TRUE, 'zoom' => 90));
		$this->header($sh, 11, 'DANH SÁCH KHÁCH HÀNG', 'Xuất lúc '.date('H:i d/m/Y').' · '.count($list).' khách hàng');
		$rows = array();
		foreach ($list as $i => $c)
		{
			$rows[] = array($i + 1, 'KH'.str_pad($c['id'], 4, '0', STR_PAD_LEFT), $c['fullname'], $c['username'] ?: '—', $c['email'], $c['phone'], $c['address'],
				vn_date($c['created'], 'd/m/Y'), (int) $c['orders'], (int) $c['spent'], $c['username'] ? array('Thành viên', 'violet') : array('Vãng lai', 'muted'));
		}
		list($hr) = $this->table($sh, array(array('STT', 'td_c'), array('Mã KH', 'td_code'), array('Họ tên', 'td_b'), array('Tài khoản', 'td'), array('Email', 'td'), array('Điện thoại', 'td_c'),
			array('Địa chỉ', 'td'), array('Ngày tạo', 'td_c'), array('Số đơn', 'int'), array('Đã chi tiêu', 'money_b'), array('Loại', 'status')),
			$rows, array(0 => 'TỔNG', 8 => 'sum', 9 => 'sum'));
		$this->fix_sheet($sh, 'D'.($hr + 1), 'A'.$hr.':K'.($hr + count($rows)));
		$this->footer($sh, 11, $user);
		return $x;
	}

	protected function fix_sheet($sh, $freeze, $filter = NULL)
	{
		$this->x->set_option($sh, 'freeze', $freeze);
		if ($filter) $this->x->set_option($sh, 'filter', $filter);
	}

	// ======================================================================
	// Báo cáo thống kê tổng hợp
	// ======================================================================
	public function report_workbook(array $d, $user)
	{
		$x = $this->init('Báo cáo kinh doanh');
		$s = $this->s;
		$r = $d['r']; $k = $d['k']; $kp = $d['kp'];
		$period = 'Kỳ báo cáo: '.date('d/m/Y', strtotime($r['from'])).' - '.date('d/m/Y', strtotime($r['to'])).' ('.$r['days'].' ngày) · So sánh với kỳ trước: '.date('d/m/Y', strtotime($r['prev_from'])).' - '.date('d/m/Y', strtotime($r['prev_to']));

		// ---------- Sheet 1: Tổng quan ----------
		$sh = $x->add_sheet('Tổng quan', array('widths' => array(3, 26, 20, 2, 26, 20, 2, 26, 20, 3), 'tab' => self::RED, 'zoom' => 95));
		$this->header($sh, 10, 'BÁO CÁO KẾT QUẢ KINH DOANH', $period);
		$this->section($sh, 10, 'CHỈ SỐ CHÍNH');
		$kpis = array(
			array('DOANH THU (ĐÃ THANH TOÁN)', $k['revenue'], 'kpi_val', Report_excel_delta($k['revenue'], $kp['revenue'])),
			array('SỐ ĐƠN HÀNG', $k['orders_total'], 'kpi_int', Report_excel_delta($k['orders_total'], $kp['orders_total'])),
			array('GIÁ TRỊ ĐƠN TRUNG BÌNH', $k['aov'], 'kpi_val', Report_excel_delta($k['aov'], $kp['aov'])),
			array('SẢN PHẨM ĐÃ BÁN', $k['items_sold'], 'kpi_int', Report_excel_delta($k['items_sold'], $kp['items_sold'])),
			array('KHÁCH HÀNG MỚI', $k['new_customers'], 'kpi_int', Report_excel_delta($k['new_customers'], $kp['new_customers'])),
			array('TỶ LỆ HỦY ĐƠN', $k['cancel_rate'] / 100, 'kpi_pct', Report_excel_delta($k['cancel_rate'], $kp['cancel_rate'], TRUE)),
			array('DOANH THU ONLINE (VNPAY)', $k['revenue_vnpay'], 'kpi_val', NULL),
			array('DOANH THU SHIP COD', $k['revenue_cod'], 'kpi_val', NULL),
			array('VOUCHER ĐÃ GIẢM', $k['discount'], 'kpi_val', NULL),
		);
		foreach (array_chunk($kpis, 3) as $chunk)
		{
			$l = array(''); $v = array(''); $sub = array('');
			foreach ($chunk as $i => $kp_)
			{
				$l[] = array('v' => $kp_[0], 's' => $s['kpi_lbl']); $l[] = array('v' => '', 's' => $s['kpi_lbl']); $l[] = '';
				$v[] = array('v' => $kp_[1], 's' => $s[$kp_[2]]); $v[] = array('v' => '', 's' => $s['kpi_val']); $v[] = '';
				$txt = $kp_[3] ? $kp_[3][0] : 'Trong kỳ báo cáo';
				$st = $kp_[3] ? $kp_[3][1] : 'kpi_sub';
				$sub[] = array('v' => $txt, 's' => $s[$st]); $sub[] = array('v' => '', 's' => $s[$st]); $sub[] = '';
			}
			$r1 = $x->row($sh, $l, 0, 20); $r2 = $x->row($sh, $v, 0, 30); $r3 = $x->row($sh, $sub, 0, 18);
			foreach (array('B', 'E', 'H') as $j => $c)
			{
				if ( ! isset($chunk[$j])) continue;
				$n = chr(ord($c) + 1);
				$x->merge($sh, "$c$r1:$n$r1"); $x->merge($sh, "$c$r2:$n$r2"); $x->merge($sh, "$c$r3:$n$r3");
			}
			$x->blank($sh, 10);
		}

		$this->section($sh, 10, 'TRẠNG THÁI ĐƠN HÀNG');
		$rows = array(); $i = 0;
		$colors = array(0 => 'warning', 1 => 'info', 2 => 'success', 3 => 'danger', 4 => 'muted');
		foreach ($d['status'] as $st => $v)
		{
			$rows[] = array('', array($v['label'], $colors[$st]), (int) $v['n'], '', $k['orders_total'] ? $v['n'] / $k['orders_total'] : 0, (int) $v['total']);
		}
		$this->mini_table($sh, array(array('', 'skip'), array('Trạng thái', 'status'), array('Số đơn', 'int'), array('', 'gap'), array('Tỷ lệ', 'pct'), array('Giá trị đơn', 'money_b')), $rows, array(2 => 'sum', 5 => 'sum', 1 => 'Tổng'));
		$x->blank($sh, 10);

		$this->section($sh, 10, 'DOANH THU THEO HÌNH THỨC THANH TOÁN');
		$this->mini_table($sh, array(array('', 'skip'), array('Hình thức', 'td_b'), array('Doanh thu', 'money_b'), array('', 'gap'), array('Tỷ trọng', 'pct')), array(
			array('', 'Thanh toán online (VNPAY)', $k['revenue_vnpay'], '', $k['revenue'] ? $k['revenue_vnpay'] / $k['revenue'] : 0),
			array('', 'Ship COD', $k['revenue_cod'], '', $k['revenue'] ? $k['revenue_cod'] / $k['revenue'] : 0),
		), array(2 => 'sum', 1 => 'Tổng'));
		$this->footer($sh, 10, $user);

		// ---------- Sheet 2: Doanh thu theo thời gian ----------
		$sh = $x->add_sheet($r['group'] === 'month' ? 'Doanh thu theo tháng' : 'Doanh thu theo ngày', array('widths' => array(6, 16, 14, 14, 14, 14, 20, 18, 34), 'tab' => '2A78D6', 'zoom' => 95));
		$this->header($sh, 9, 'DOANH THU THEO '.($r['group'] === 'month' ? 'THÁNG' : 'NGÀY'), $period);
		$max = 1; foreach ($d['series'] as $p) $max = max($max, $p['revenue']);
		$rows = array();
		foreach ($d['series'] as $i => $p)
		{
			$rows[] = array($i + 1, $r['group'] === 'month' ? 'Tháng '.date('m/Y', strtotime($p['key'].'-01')) : date('d/m/Y', strtotime($p['key'])), $p['orders'], $p['valid_orders'], $p['cancelled'], $p['items'], $p['revenue'], $p['orders'] ? (int) round($p['revenue'] / max(1, $p['valid_orders'])) : 0, str_repeat('█', (int) round($p['revenue'] / $max * 24)));
		}
		list($hr) = $this->table($sh, array(array('STT', 'td_c'), array($r['group'] === 'month' ? 'Tháng' : 'Ngày', 'td_b'), array('Tổng đơn', 'int'), array('Đơn hợp lệ', 'int'), array('Đơn hủy', 'int'), array('SP bán ra', 'int'), array('Doanh thu', 'money_b'), array('TB / đơn', 'money'), array('Biểu đồ doanh thu', 'bar')),
			$rows, array(0 => 'TỔNG', 2 => 'sum', 3 => 'sum', 4 => 'sum', 5 => 'sum', 6 => 'sum'));
		$this->fix_sheet($sh, 'C'.($hr + 1));
		$this->footer($sh, 9, $user);

		// ---------- Sheet 3: Sản phẩm ----------
		$sh = $x->add_sheet('Top sản phẩm', array('widths' => array(6, 66, 14, 10, 10, 18, 11, 26), 'tab' => '1BAF7A', 'landscape' => TRUE, 'zoom' => 95));
		$this->header($sh, 8, 'TOP SẢN PHẨM THEO DOANH THU', $period);
		$tot = 0; foreach ($d['top_products'] as $p) $tot += $p['revenue'];
		$max = 1; foreach ($d['top_products'] as $p) $max = max($max, $p['revenue']);
		$rows = array();
		foreach ($d['top_products'] as $i => $p)
		{
			$rows[] = array($i + 1, $p['name'], $p['category'], (int) $p['qty'], (int) $p['orders'], (int) $p['revenue'], $tot ? $p['revenue'] / $tot : 0, str_repeat('█', (int) round($p['revenue'] / $max * 20)));
		}
		list($hr) = $this->table($sh, array(array('Hạng', 'td_c'), array('Sản phẩm', 'td_b'), array('Danh mục', 'td'), array('SL bán', 'int'), array('Số đơn', 'int'), array('Doanh thu', 'money_b'), array('Tỷ trọng', 'pct'), array('', 'bar')),
			$rows, array(1 => 'TỔNG', 3 => 'sum', 4 => 'sum', 5 => 'sum'));
		$this->fix_sheet($sh, 'A'.($hr + 1), 'A'.$hr.':G'.($hr + count($rows)));
		$this->footer($sh, 8, $user);

		// ---------- Sheet 4: Danh mục & khu vực ----------
		$sh = $x->add_sheet('Danh mục & Khu vực', array('widths' => array(6, 30, 14, 20, 12, 4, 6, 26, 12, 20), 'tab' => 'EDA100', 'zoom' => 95));
		$this->header($sh, 10, 'DOANH THU THEO DANH MỤC & KHU VỰC', $period);
		$catTot = 0; foreach ($d['categories'] as $c) $catTot += $c['revenue'];
		$x->row($sh, array(array('v' => 'Theo danh mục', 's' => $s['section']), array('v' => '', 's' => $s['section_f']), array('v' => '', 's' => $s['section_f']), array('v' => '', 's' => $s['section_f']), array('v' => '', 's' => $s['section_f']), '',
			array('v' => 'Theo tỉnh / thành phố', 's' => $s['section']), array('v' => '', 's' => $s['section_f']), array('v' => '', 's' => $s['section_f']), array('v' => '', 's' => $s['section_f'])), 0, 22);
		$x->blank($sh, 6);
		$hd = array(); foreach (array('#', 'Danh mục', 'SL bán', 'Doanh thu', 'Tỷ trọng') as $h) $hd[] = array('v' => $h, 's' => $s['th']);
		$hd[] = ''; foreach (array('#', 'Tỉnh / Thành', 'Số đơn', 'Doanh thu') as $h) $hd[] = array('v' => $h, 's' => $s['th']);
		$x->row($sh, $hd, 0, 26);
		$n = max(count($d['categories']), count($d['provinces']));
		for ($i = 0; $i < $n; $i++)
		{
			$z = $i % 2 ? 'z_' : '';
			$row = array();
			if (isset($d['categories'][$i]))
			{
				$c = $d['categories'][$i];
				$row = array(array('v' => $i + 1, 's' => $s[$z.'td_c']), array('v' => $c['name'], 's' => $s[$z.'td_b']), array('v' => (int) $c['qty'], 's' => $s[$z.'int']), array('v' => (int) $c['revenue'], 's' => $s[$z.'money_b']), array('v' => $catTot ? $c['revenue'] / $catTot : 0, 's' => $s[$z.'pct']));
			}
			else $row = array('', '', '', '', '');
			$row[] = '';
			if (isset($d['provinces'][$i]))
			{
				$p = $d['provinces'][$i];
				$row = array_merge($row, array(array('v' => $i + 1, 's' => $s[$z.'td_c']), array('v' => $p['name'], 's' => $s[$z.'td_b']), array('v' => (int) $p['orders'], 's' => $s[$z.'int']), array('v' => (int) $p['revenue'], 's' => $s[$z.'money_b'])));
			}
			$x->row($sh, $row, 0, 20);
		}
		$this->footer($sh, 10, $user);

		// ---------- Sheet 5: Khách hàng & voucher ----------
		$sh = $x->add_sheet('Khách hàng & Voucher', array('widths' => array(6, 28, 30, 15, 10, 18, 4, 6, 18, 10, 16, 18), 'tab' => '6250D6', 'zoom' => 95));
		$this->header($sh, 12, 'KHÁCH HÀNG THÂN THIẾT & HIỆU QUẢ VOUCHER', $period);
		$this->section($sh, 6, 'TOP KHÁCH HÀNG CHI TIÊU');
		$rows = array();
		foreach ($d['top_customers'] as $i => $c) $rows[] = array($i + 1, $c['fullname'], $c['email'], $c['phone'], (int) $c['orders'], (int) $c['spent']);
		$this->table($sh, array(array('Hạng', 'td_c'), array('Khách hàng', 'td_b'), array('Email', 'td'), array('Điện thoại', 'td_c'), array('Số đơn', 'int'), array('Chi tiêu', 'money_b')), $rows, array(1 => 'TỔNG', 4 => 'sum', 5 => 'sum'));
		$x->blank($sh, 14);
		$this->section($sh, 6, 'VOUCHER ĐƯỢC SỬ DỤNG');
		$rows = array();
		foreach ($d['vouchers'] as $i => $v) $rows[] = array($i + 1, $v['code'], '', '', (int) $v['uses'], (int) $v['discount']);
		$this->table($sh, array(array('#', 'td_c'), array('Mã voucher', 'td_code'), array('', 'td'), array('', 'td'), array('Lượt dùng', 'int'), array('Tổng tiền giảm', 'money_b')), $rows, array(1 => 'TỔNG', 4 => 'sum', 5 => 'sum'));
		$this->footer($sh, 6, $user);

		// ---------- Sheet 6: Chi tiết đơn hàng ----------
		$sh = $x->add_sheet('Chi tiết đơn hàng', array('widths' => array(6, 17, 17, 22, 13, 18, 7, 14, 12, 12, 15, 17, 26), 'tab' => '0F172A', 'landscape' => TRUE, 'zoom' => 90));
		$this->header($sh, 13, 'CHI TIẾT ĐƠN HÀNG TRONG KỲ', $period.' · '.count($d['orders']).' đơn');
		$rows = array();
		foreach ($d['orders'] as $i => $o)
		{
			$rows[] = array($i + 1, '#'.$o['orderCode'], vn_date($o['orderdate']), $o['fullname'], $o['phone'], $o['province_name'], (int) $o['qty'], (int) $o['subtotal'], (int) $o['price_ship'], (int) $o['coupon'], (int) $o['money'],
				$this->status_cell($o), array(((int) $o['payment_type'] === 1 ? 'Online' : 'COD').' · '.payment_status($o['payment_status']), payment_status($o['payment_status'], 'class')));
		}
		list($hr) = $this->table($sh, array(array('STT', 'td_c'), array('Mã đơn', 'td_code'), array('Ngày đặt', 'td_c'), array('Khách hàng', 'td_b'), array('Điện thoại', 'td_c'), array('Tỉnh / Thành', 'td'),
			array('SL', 'int'), array('Tiền hàng', 'money'), array('Phí ship', 'money'), array('Giảm giá', 'money'), array('Thành tiền', 'money_b'), array('Trạng thái', 'status'), array('Thanh toán', 'status')),
			$rows, array(0 => 'TỔNG CỘNG', 6 => 'sum', 7 => 'sum', 8 => 'sum', 9 => 'sum', 10 => 'sum'));
		$this->fix_sheet($sh, 'C'.($hr + 1), 'A'.$hr.':M'.($hr + count($rows)));
		$this->footer($sh, 13, $user);

		return $x;
	}

	protected function mini_table($sh, $cols, $rows, $totals)
	{
		return $this->table($sh, $cols, $rows, $totals);
	}
}

/** Chuỗi so sánh kỳ trước cho Excel: array(text, style) */
function Report_excel_delta($cur, $prev, $invert = FALSE)
{
	$pct = Mreport::delta($cur, $prev);
	$good = $invert ? $pct < 0 : $pct > 0;
	$arrow = $pct > 0 ? '▲' : ($pct < 0 ? '▼' : '■');
	return array($arrow.' '.abs($pct).'% so với kỳ trước', $pct == 0 ? 'kpi_sub' : ($good ? 'kpi_up' : 'kpi_down'));
}
