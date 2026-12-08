<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Review extends Admin_Crud {

	protected function config()
	{
		$self = $this;
		$stars = function ($n) { $s = ''; for ($i = 1; $i <= 5; $i++) $s .= '<i class="fa fa-star'.($i <= $n ? '' : ' off').'"></i>'; return '<span class="adm-stars">'.$s.'</span>'; };
		return array(
			'table'     => 'db_review',
			'base'      => 'admin/review',
			'title'     => 'Đánh giá sản phẩm',
			'subtitle'  => 'Kiểm duyệt đánh giá của khách hàng',
			'item'      => 'đánh giá',
			'prefix'    => 'DG',
			'trash'     => FALSE,
			'select'    => 't.*, p.name AS product_name, p.avatar, p.alias',
			'joins'     => array(array('db_product p', 'p.id = t.product_id')),
			'search'    => array('t.content', 't.fullname', 'p.name'),
			'search_ph' => 'Tìm nội dung, người đánh giá, sản phẩm...',
			'filters'   => array(
				'rating' => array('Mọi số sao', array('5' => '5 sao', '4' => '4 sao', '3' => '3 sao', '2' => '2 sao', '1' => '1 sao'), function ($db, $v) { $db->where('t.rating', (int) $v); }),
				'status' => array('Mọi trạng thái', array('1' => 'Đang hiển thị', '0' => 'Đã ẩn'), function ($db, $v) { $db->where('t.status', (int) $v); }),
				'member' => array('Mọi người đánh giá', array('1' => 'Thành viên', '0' => 'Khách'), function ($db, $v) { (int) $v ? $db->where('t.customer_id IS NOT NULL', NULL, FALSE) : $db->where('t.customer_id IS NULL', NULL, FALSE); }),
			),
			'sorts'     => array('newest' => array('Mới nhất', 't.created_at DESC'), 'low' => array('Điểm thấp trước', 't.rating ASC, t.created_at DESC'), 'high' => array('Điểm cao trước', 't.rating DESC, t.created_at DESC')),
			'columns'   => array(
				array('Mã', function ($r) { return '<span class="adm-id">DG'.str_pad($r['id'], 4, '0', STR_PAD_LEFT).'</span>'; }),
				array('Sản phẩm', function ($r) { return '<div class="adm-user"><img class="adm-thumb" src="'.e(product_img($r['avatar'])).'"><span class="adm-cell-main" style="max-width:240px;white-space:normal;font-size:12.5px">'.e($r['product_name'] ?: 'Sản phẩm đã xóa').'</span></div>'; }),
				array('Người đánh giá', function ($r) { return '<span class="adm-cell-main">'.e($r['fullname']).'</span><span class="adm-cell-sub">'.($r['customer_id'] ? '<i class="fa fa-check-circle" style="color:#16a34a"></i> Thành viên' : 'Khách').'</span>'; }, 'nowrap'),
				array('Đánh giá', function ($r) use ($stars) { return $stars((int) $r['rating']).'<span class="adm-cell-sub" style="max-width:380px;white-space:normal;color:#334155">'.e($r['content']).'</span>'; }),
				array('Thời gian', function ($r) { return vn_date($r['created_at']); }, 'nowrap'),
			),
			'status_label' => 'Hiển thị',
			'can_insert' => FALSE,
			'admin_only' => FALSE,
			'fields'    => array(),
			'kpis'      => function () use ($self) {
				$r = $self->db->query('SELECT COUNT(*) total, ROUND(AVG(rating),2) avg, SUM(rating >= 4) good, SUM(rating <= 2) bad, SUM(status = 0) hidden FROM db_review')->row_array();
				return array(
					array('Tổng đánh giá', number_format($r['total']), 'fa-comments-o', 'ic-blue'),
					array('Điểm trung bình', $r['avg'].' <small>/ 5</small>', 'fa-star', 'ic-amber'),
					array('Tích cực (4-5★)', number_format($r['good']), 'fa-thumbs-o-up', 'ic-green'),
					array('Tiêu cực (1-2★)', number_format($r['bad']), 'fa-thumbs-o-down', 'ic-red'),
					array('Đang ẩn', number_format($r['hidden']), 'fa-eye-slash', 'ic-slate'),
				);
			},
			'actions'   => function ($r) { return $r['alias'] ? '<a class="btn adm-icon-btn" target="_blank" href="'.e(base_url($r['alias'])).'#reviews" title="Xem trên web"><i class="fa fa-external-link"></i></a>' : ''; },
		);
	}
}
