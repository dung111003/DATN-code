<?php defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| Helper dùng chung cho toàn website
| - env(): đọc biến môi trường từ file .env ở thư mục gốc
| - money(), e(), các nhãn trạng thái đơn hàng / thanh toán
| -------------------------------------------------------------------
*/

if ( ! function_exists('env'))
{
	function env($key, $default = NULL)
	{
		static $vars = NULL;
		if ($vars === NULL)
		{
			$vars = array();
			$file = FCPATH.'.env';
			if (is_file($file))
			{
				foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line)
				{
					$line = trim($line);
					if ($line === '' || $line[0] === '#' || strpos($line, '=') === FALSE) continue;
					list($k, $v) = explode('=', $line, 2);
					$k = trim($k);
					$v = trim($v);
					if (strlen($v) > 1 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0])
					{
						$v = substr($v, 1, -1);
					}
					$vars[$k] = $v;
				}
				// Thay thế ${VAR}
				foreach ($vars as $k => $v)
				{
					$vars[$k] = preg_replace_callback('/\$\{([A-Z0-9_]+)\}/', function ($m) use (&$vars) {
						return isset($vars[$m[1]]) ? $vars[$m[1]] : '';
					}, $v);
				}
			}
		}
		if (getenv($key) !== FALSE) return getenv($key);
		return (isset($vars[$key]) && $vars[$key] !== '') ? $vars[$key] : $default;
	}
}

if ( ! function_exists('shop_name'))
{
	function shop_name()
	{
		return env('SHOP_NAME', 'Mobile Shop');
	}
}

if ( ! function_exists('e'))
{
	function e($value)
	{
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	}
}

if ( ! function_exists('money'))
{
	function money($value, $suffix = '₫')
	{
		return number_format((float) $value, 0, ',', '.').$suffix;
	}
}

if ( ! function_exists('product_price'))
{
	/** Giá bán thực tế của sản phẩm (ưu tiên giá khuyến mãi). */
	function product_price($row)
	{
		if ( ! is_array($row)) return 0;
		$sale = isset($row['price_sale']) ? (int) $row['price_sale'] : 0;
		$price = isset($row['price']) ? (int) $row['price'] : 0;
		return $sale > 0 ? $sale : $price;
	}
}

if ( ! function_exists('product_stock'))
{
	function product_stock($row)
	{
		if ( ! is_array($row)) return 0;
		return max(0, (int) (isset($row['number']) ? $row['number'] : 0) - (int) (isset($row['number_buy']) ? $row['number_buy'] : 0));
	}
}

if ( ! function_exists('product_img'))
{
	/** Đường dẫn ảnh sản phẩm, có ảnh dự phòng khi trống / không tồn tại. */
	function product_img($file)
	{
		$file = trim((string) $file);
		if ($file !== '' && is_file(FCPATH.'public/images/products/'.$file))
		{
			return 'public/images/products/'.$file;
		}
		return 'public/images/no-image.svg';
	}
}

if ( ! function_exists('order_status_list'))
{
	function order_status_list()
	{
		return array(
			0 => array('label' => 'Chờ duyệt',       'class' => 'warning', 'icon' => 'fa-clock-o'),
			1 => array('label' => 'Đang giao hàng',  'class' => 'info',    'icon' => 'fa-truck'),
			2 => array('label' => 'Đã giao',         'class' => 'success', 'icon' => 'fa-check-circle'),
			3 => array('label' => 'Khách đã hủy',    'class' => 'danger',  'icon' => 'fa-times-circle'),
			4 => array('label' => 'Shop đã hủy',     'class' => 'danger',  'icon' => 'fa-ban'),
		);
	}
}

if ( ! function_exists('order_status'))
{
	function order_status($status, $key = 'label')
	{
		$list = order_status_list();
		$status = (int) $status;
		return isset($list[$status]) ? $list[$status][$key] : '';
	}
}

if ( ! function_exists('order_status_badge'))
{
	function order_status_badge($status)
	{
		return '<span class="st-badge st-'.order_status($status, 'class').'"><i class="fa '.order_status($status, 'icon').'"></i> '.order_status($status).'</span>';
	}
}

if ( ! function_exists('payment_method'))
{
	function payment_method($type)
	{
		return ((int) $type === 1) ? 'Thanh toán online (VNPAY)' : 'Ship COD (thanh toán khi nhận hàng)';
	}
}

if ( ! function_exists('payment_status_list'))
{
	function payment_status_list()
	{
		return array(
			0 => array('label' => 'Chưa thanh toán', 'class' => 'muted'),
			1 => array('label' => 'Đã thanh toán',   'class' => 'success'),
			2 => array('label' => 'Thanh toán lỗi',  'class' => 'danger'),
			3 => array('label' => 'Chờ hoàn tiền',   'class' => 'warning'),
			4 => array('label' => 'Đã hoàn tiền',    'class' => 'violet'),
		);
	}
}

if ( ! function_exists('payment_status'))
{
	function payment_status($status, $key = 'label')
	{
		$list = payment_status_list();
		$status = (int) $status;
		return isset($list[$status]) ? $list[$status][$key] : '';
	}
}

if ( ! function_exists('payment_status_badge'))
{
	function payment_status_badge($status)
	{
		return '<span class="st-badge st-'.payment_status($status, 'class').'">'.payment_status($status).'</span>';
	}
}

if ( ! function_exists('voucher_label'))
{
	/** Mô tả ngắn mức giảm của voucher: "Giảm 10% (tối đa 500.000₫)" hoặc "Giảm 100.000₫". */
	function voucher_label($v)
	{
		if ( ! is_array($v)) return '';
		if (isset($v['type']) && $v['type'] === 'percent')
		{
			$s = 'Giảm '.(int) $v['discount'].'%';
			if ((int) $v['max_discount'] > 0) $s .= ' (tối đa '.money($v['max_discount']).')';
			return $s;
		}
		return 'Giảm '.money($v['discount']);
	}
}

if ( ! function_exists('vn_date'))
{
	function vn_date($datetime, $format = 'd/m/Y H:i')
	{
		if (empty($datetime) || strpos($datetime, '0000-00-00') === 0) return '—';
		$t = strtotime($datetime);
		return $t ? date($format, $t) : '—';
	}
}

if ( ! function_exists('query_url'))
{
	/** Tạo URL giữ nguyên query string hiện tại, ghi đè các tham số truyền vào (NULL = xóa). */
	function query_url($base, array $override = array(), array $current = NULL)
	{
		$params = ($current === NULL) ? $_GET : $current;
		foreach ($override as $k => $v)
		{
			if ($v === NULL || $v === '') unset($params[$k]);
			else $params[$k] = $v;
		}
		$params = array_filter($params, function ($v) { return $v !== '' && $v !== NULL && $v !== array(); });
		$qs = http_build_query($params);
		return $base.($qs ? '?'.$qs : '');
	}
}

if ( ! function_exists('paginate'))
{
	/**
	 * HTML phân trang dùng tham số ?page=
	 */
	function paginate($total, $per_page, $page, $base, $class = 'pager-modern')
	{
		$pages = (int) ceil($total / max(1, $per_page));
		if ($pages <= 1) return '';
		$page = max(1, min($pages, (int) $page));
		$html = '<nav class="'.$class.'"><ul class="pagination">';
		$link = function ($p, $label, $disabled = FALSE, $active = FALSE) use ($base) {
			if ($disabled) return '<li class="disabled"><span>'.$label.'</span></li>';
			if ($active) return '<li class="active"><span>'.$label.'</span></li>';
			return '<li><a href="'.e(query_url($base, array('page' => $p > 1 ? $p : NULL))).'">'.$label.'</a></li>';
		};
		$html .= $link($page - 1, '&lsaquo;', $page == 1);
		$start = max(1, $page - 2);
		$end = min($pages, $page + 2);
		if ($start > 1)
		{
			$html .= $link(1, '1');
			if ($start > 2) $html .= '<li class="disabled"><span>…</span></li>';
		}
		for ($i = $start; $i <= $end; $i++) $html .= $link($i, $i, FALSE, $i == $page);
		if ($end < $pages)
		{
			if ($end < $pages - 1) $html .= '<li class="disabled"><span>…</span></li>';
			$html .= $link($pages, $pages);
		}
		$html .= $link($page + 1, '&rsaquo;', $page == $pages);
		return $html.'</ul></nav>';
	}
}

if ( ! function_exists('client_ip'))
{
	function client_ip()
	{
		$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1';
		return ($ip === '::1') ? '127.0.0.1' : $ip;
	}
}

if ( ! function_exists('payment_method_badge'))
{
	function payment_method_badge($type)
	{
		return ((int) $type === 1)
			? '<span class="pm-badge pm-vnpay" title="Thanh toán online qua VNPAY"><i class="fa fa-credit-card"></i> Online</span>'
			: '<span class="pm-badge pm-cod" title="Thanh toán khi nhận hàng"><i class="fa fa-truck"></i> Ship COD</span>';
	}
}

if ( ! function_exists('delta_badge'))
{
	/** Huy hiệu % tăng giảm so với kỳ trước */
	function delta_badge($pct, $invert = FALSE)
	{
		$pct = (float) $pct;
		$good = $invert ? $pct < 0 : $pct > 0;
		$cls = $pct == 0 ? 'flat' : ($good ? 'up' : 'down');
		$icon = $pct > 0 ? 'fa-arrow-up' : ($pct < 0 ? 'fa-arrow-down' : 'fa-minus');
		return '<span class="adm-delta '.$cls.'"><i class="fa '.$icon.'"></i> '.abs($pct).'%</span>';
	}
}

if ( ! function_exists('short_money'))
{
	/** 1.250.000.000 -> 1,25 tỷ ; 15.300.000 -> 15,3 tr */
	function short_money($v)
	{
		$v = (float) $v;
		if (abs($v) >= 1e9) return rtrim(rtrim(number_format($v / 1e9, 2, ',', '.'), '0'), ',').' tỷ';
		if (abs($v) >= 1e6) return rtrim(rtrim(number_format($v / 1e6, 1, ',', '.'), '0'), ',').' tr';
		return number_format($v, 0, ',', '.').'₫';
	}
}

if ( ! function_exists('sort_link'))
{
	/** Link sắp xếp cột bảng admin: ?sort=field_asc|field_desc */
	function sort_link($base, $field, $label)
	{
		$cur = isset($_GET['sort']) ? $_GET['sort'] : '';
		$dir = ($cur === $field.'_asc') ? 'desc' : 'asc';
		$icon = $cur === $field.'_asc' ? ' <i class="fa fa-sort-asc"></i>' : ($cur === $field.'_desc' ? ' <i class="fa fa-sort-desc"></i>' : ' <i class="fa fa-sort" style="opacity:.35"></i>');
		return '<a href="'.e(query_url($base, array('sort' => $field.'_'.$dir, 'page' => NULL))).'">'.$label.$icon.'</a>';
	}
}

if ( ! function_exists('order_stage'))
{
	/**
	 * Trạng thái hiển thị kết hợp loại thanh toán:
	 *  Online: Chờ thanh toán -> Đã thanh toán, chờ xác nhận -> Đang giao -> Hoàn tất
	 *  COD   : Chờ xác nhận -> Đang giao (thu tiền khi giao) -> Hoàn tất
	 */
	function order_stage($o)
	{
		$st = (int) $o['status']; $online = (int) $o['payment_type'] === 1; $ps = (int) $o['payment_status'];
		if ($st === 0 && $online && $ps === 2) return array('Thanh toán thất bại', 'danger', 'fa-exclamation-circle');
		if ($st === 0 && $online && $ps !== 1) return array('Chờ thanh toán', 'muted', 'fa-hourglass-half');
		if ($st === 0 && $online) return array('Đã thanh toán · chờ xác nhận', 'warning', 'fa-clock-o');
		if ($st === 0) return array('Chờ xác nhận', 'warning', 'fa-clock-o');
		if ($st === 1) return array($online ? 'Đang giao hàng' : 'Đang giao · chờ thu tiền', 'info', 'fa-truck');
		if ($st === 2) return array('Hoàn tất', 'success', 'fa-check-circle');
		if ($ps === 3) return array(order_status($st).' · chờ hoàn tiền', 'danger', 'fa-undo');
		return array(order_status($st), 'danger', $st === 3 ? 'fa-times-circle' : 'fa-ban');
	}
}

if ( ! function_exists('order_stage_badge'))
{
	function order_stage_badge($o)
	{
		$s = order_stage($o);
		return '<span class="st-badge st-'.$s[1].'"><i class="fa '.$s[2].'"></i> '.$s[0].'</span>';
	}
}

if ( ! function_exists('vn_number_words'))
{
	/** Đọc số tiền thành chữ tiếng Việt: 1250000 -> "Một triệu hai trăm năm mươi nghìn đồng" */
	function vn_number_words($n)
	{
		$n = (int) round($n);
		if ($n === 0) return 'Không đồng';
		$digits = array('không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín');
		$units = array('', ' nghìn', ' triệu', ' tỷ', ' nghìn tỷ', ' triệu tỷ');
		$read3 = function ($num, $full) use ($digits) {
			$h = intdiv($num, 100); $t = intdiv($num % 100, 10); $u = $num % 10;
			$s = array();
			if ($full || $h > 0) $s[] = $digits[$h].' trăm';
			if ($t > 1) { $s[] = $digits[$t].' mươi'; if ($u == 1) $s[] = 'mốt'; elseif ($u == 5) $s[] = 'lăm'; elseif ($u > 0) $s[] = $digits[$u]; }
			elseif ($t == 1) { $s[] = 'mười'; if ($u == 5) $s[] = 'lăm'; elseif ($u > 0) $s[] = $digits[$u]; }
			elseif ($u > 0) { if ($full || $h > 0) $s[] = 'lẻ'; $s[] = $digits[$u]; }
			return implode(' ', $s);
		};
		$groups = array();
		while ($n > 0) { $groups[] = $n % 1000; $n = intdiv($n, 1000); }
		$out = array();
		for ($i = count($groups) - 1; $i >= 0; $i--)
		{
			if ($groups[$i] === 0) continue;
			$out[] = $read3($groups[$i], $i < count($groups) - 1).$units[$i];
		}
		$str = trim(preg_replace('/\s+/', ' ', implode(' ', $out)));
		return mb_strtoupper(mb_substr($str, 0, 1)).mb_substr($str, 1).' đồng';
	}
}

if ( ! function_exists('short_place'))
{
	/** "Thành phố Hồ Chí Minh" -> "TP Hồ Chí Minh", "Tỉnh Nghệ An" -> "Nghệ An" */
	function short_place($name)
	{
		return preg_replace(array('/^Thành phố /u', '/^Tỉnh /u'), array('TP ', ''), (string) $name);
	}
}
