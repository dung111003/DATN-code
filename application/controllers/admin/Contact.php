<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Contact extends Admin_Crud {

	protected function config()
	{
		$self = $this;
		return array(
			'table'      => 'db_contact',
			'base'       => 'admin/contact',
			'title'      => 'Liên hệ & góp ý',
			'subtitle'   => 'Tin nhắn khách gửi từ trang Liên hệ',
			'item'       => 'liên hệ',
			'prefix'     => 'LH',
			'search'     => array('t.fullname', 't.email', 't.phone', 't.title', 't.content'),
			'search_ph'  => 'Tìm tên, email, SĐT, nội dung...',
			'filters'    => array(
				'status' => array('Mọi trạng thái', array('0' => 'Chưa xử lý', '1' => 'Đã xử lý'), function ($db, $v) { $db->where('t.status', (int) $v); }),
			),
			'sorts'      => array('newest' => array('Mới nhất', 't.id DESC'), 'oldest' => array('Cũ nhất', 't.id ASC')),
			'columns'    => array(
				array('Mã', function ($r) { return '<span class="adm-id">LH'.str_pad($r['id'], 4, '0', STR_PAD_LEFT).'</span>'; }),
				array('Người gửi', function ($r) { return '<div class="adm-user"><span class="adm-avatar">'.e(mb_strtoupper(mb_substr(trim($r['fullname']), 0, 1))).'</span><div><span class="adm-cell-main">'.e($r['fullname']).'</span><span class="adm-cell-sub">'.e($r['email']).' · '.e($r['phone']).'</span></div></div>'; }, 'nowrap'),
				array('Nội dung', function ($r) { return '<span class="adm-cell-main">'.e($r['title']).'</span><span class="adm-cell-sub" style="max-width:460px;white-space:normal">'.e($r['content']).'</span>'; }),
				array('Ngày gửi', function ($r) { return vn_date($r['created_at']); }, 'nowrap'),
				array('Tình trạng', function ($r) { return (int) $r['status'] === 1 ? '<span class="st-badge st-success"><i class="fa fa-check"></i> Đã xử lý</span>' : '<span class="st-badge st-warning"><i class="fa fa-clock-o"></i> Chưa xử lý</span>'; }),
			),
			'status_label' => 'Đã xử lý',
			'can_insert' => FALSE,
			'fields'     => array(),
			'kpis'       => function () use ($self) {
				$r = $self->db->query('SELECT COUNT(*) total, SUM(status = 0) pending, SUM(created_at >= ?) week FROM db_contact WHERE trash = 1', array(date('Y-m-d', strtotime('-7 days'))))->row_array();
				return array(
					array('Tổng liên hệ', (int) $r['total'], 'fa-envelope-o', 'ic-blue'),
					array('Chưa xử lý', (int) $r['pending'], 'fa-clock-o', 'ic-amber'),
					array('7 ngày qua', (int) $r['week'], 'fa-calendar', 'ic-green'),
					array('Đã xử lý', (int) $r['total'] - (int) $r['pending'], 'fa-check', 'ic-violet'),
				);
			},
			'actions'    => function ($r) { return '<a class="btn adm-icon-btn primary" href="mailto:'.e($r['email']).'?subject='.rawurlencode('Phản hồi: '.$r['title']).'" title="Trả lời qua email"><i class="fa fa-reply"></i></a>'; },
		);
	}
}
