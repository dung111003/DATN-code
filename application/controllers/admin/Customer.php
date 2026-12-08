<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Customer extends Admin_Crud {

	protected function config()
	{
		$self = $this;
		return array(
			'table'     => 'db_customer',
			'base'      => 'admin/customer',
			'title'     => 'Khách hàng',
			'subtitle'  => 'Thành viên và khách vãng lai đã mua hàng',
			'item'      => 'khách hàng',
			'prefix'    => 'KH',
			'select'    => 't.*, (SELECT COUNT(*) FROM db_order o WHERE o.customerid = t.id AND o.trash = 1) AS orders,
				(SELECT COALESCE(SUM(o.money),0) FROM db_order o WHERE o.customerid = t.id AND o.trash = 1 AND o.payment_status = 1) AS spent,
				(SELECT MAX(o.orderdate) FROM db_order o WHERE o.customerid = t.id) AS last_order',
			'search'    => array('t.fullname', 't.email', 't.phone', 't.username'),
			'search_ph' => 'Tìm tên, email, SĐT, tài khoản...',
			'filters'   => array(
				'type'   => array('Mọi loại khách', array('member' => 'Thành viên', 'guest' => 'Khách vãng lai'), function ($db, $v) { $v === 'member' ? $db->where('t.username !=', '') : $db->where('t.username', ''); }),
				'buyer'  => array('Mọi tình trạng mua', array('1' => 'Đã mua hàng', '0' => 'Chưa mua hàng'), function ($db, $v) { $db->where(((int) $v ? '' : 'NOT ').'EXISTS (SELECT 1 FROM db_order o WHERE o.customerid = t.id)', NULL, FALSE); }),
				'status' => array('Mọi trạng thái', array('1' => 'Đang hoạt động', '0' => 'Đã khóa'), function ($db, $v) { $db->where('t.status', (int) $v); }),
			),
			'sorts'     => array(
				'newest' => array('Mới đăng ký', 't.id DESC'),
				'spent'  => array('Chi tiêu nhiều nhất', 'spent DESC'),
				'orders' => array('Nhiều đơn nhất', 'orders DESC'),
				'recent' => array('Mua gần đây', 'last_order DESC'),
				'name'   => array('Tên A → Z', 't.fullname ASC'),
			),
			'columns'   => array(
				array('Mã', function ($r) { return '<span class="adm-id">KH'.str_pad($r['id'], 4, '0', STR_PAD_LEFT).'</span>'; }),
				array('Khách hàng', function ($r) {
					return '<div class="adm-user"><span class="adm-avatar">'.e(mb_strtoupper(mb_substr(trim($r['fullname']) ?: '?', 0, 1))).'</span><div><span class="adm-cell-main">'.e($r['fullname']).'</span><span class="adm-cell-sub">'
						.($r['username'] ? '<span class="st-badge st-violet" style="padding:0 7px">Thành viên</span> @'.e($r['username']) : '<span class="st-badge st-muted" style="padding:0 7px">Vãng lai</span>').'</span></div></div>';
				}, 'nowrap'),
				array('Liên hệ', function ($r) { return '<span class="nowrap"><i class="fa fa-envelope-o text-muted"></i> '.e($r['email']).'</span><span class="adm-cell-sub nowrap"><i class="fa fa-phone"></i> '.e($r['phone']).'</span>'; }),
				array('Địa chỉ', function ($r) { return '<span class="text-muted">'.e(mb_strimwidth($r['address'], 0, 40, '…')).'</span>'; }, 'addr'),
				array('Đơn hàng', function ($r) { return (int) $r['orders'] ? '<a href="admin/orders?customer='.(int) $r['id'].'"><b>'.(int) $r['orders'].'</b></a>' : '<span class="text-muted">0</span>'; }, 'center'),
				array('Đã chi tiêu', function ($r) { return '<span class="adm-money">'.money($r['spent']).'</span>'.($r['last_order'] ? '<span class="adm-cell-sub">Mua gần nhất '.vn_date($r['last_order'], 'd/m/Y').'</span>' : ''); }, 'num nowrap'),
				array('Ngày tạo', function ($r) { return vn_date($r['created'], 'd/m/Y'); }, 'nowrap'),
			),
			'status_label' => 'Hoạt động',
			'admin_only' => TRUE,
			'can_insert' => FALSE,
			'fields'    => array(
				'fullname' => array('Họ và tên', 'text', 'trim|required|max_length[100]'),
				'email'    => array('Email', 'email', 'trim|required|valid_email'),
				'phone'    => array('Số điện thoại', 'tel', 'trim|max_length[13]'),
				'address'  => array('Địa chỉ', 'text', 'trim|max_length[255]'),
				'status'   => array('Cho phép hoạt động', 'checkbox'),
			),
			'kpis'      => function () use ($self) {
				$r = $self->db->query("SELECT COUNT(*) total, SUM(username <> '') members, SUM(created >= ?) new30 FROM db_customer WHERE trash = 1", array(date('Y-m-d', strtotime('-30 days'))))->row_array();
				$buyers = $self->db->query('SELECT COUNT(DISTINCT customerid) n FROM db_order WHERE trash = 1 AND payment_status = 1')->row()->n;
				$aov = $self->db->query('SELECT COALESCE(SUM(money)/NULLIF(COUNT(DISTINCT customerid),0),0) v FROM db_order WHERE trash = 1 AND payment_status = 1')->row()->v;
				return array(
					array('Tổng khách hàng', number_format($r['total']), 'fa-users', 'ic-blue'),
					array('Thành viên', number_format($r['members']), 'fa-id-card-o', 'ic-violet'),
					array('Khách mới 30 ngày', number_format($r['new30']), 'fa-user-plus', 'ic-green'),
					array('Đã mua hàng', number_format($buyers), 'fa-shopping-bag', 'ic-amber'),
					array('Chi tiêu TB / khách', short_money($aov), 'fa-money', 'ic-red'),
				);
			},
			'actions'   => function ($r) { return '<a class="btn adm-icon-btn" href="admin/orders?customer='.(int) $r['id'].'" title="Đơn hàng của khách"><i class="fa fa-shopping-cart"></i></a>'; },
			'export'    => function ($rows) use ($self) {
				$self->load->library('Report_excel');
				$self->report_excel->customers_workbook($rows, $self->session->userdata('sessionadmin'))->download('khach-hang-'.date('Ymd-His').'.xlsx');
			},
		);
	}

	protected function can_trash($row)
	{
		$n = $this->db->where('customerid', $row['id'])->count_all_results('db_order');
		return $n ? 'Khách hàng đã có '.$n.' đơn hàng, chỉ có thể khóa tài khoản (tắt "Hoạt động").' : TRUE;
	}
}
