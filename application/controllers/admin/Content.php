<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Content extends Admin_Crud {

	protected function config()
	{
		return array(
			'table'     => 'db_content',
			'base'      => 'admin/content',
			'title'     => 'Tin tức',
			'subtitle'  => 'Bài viết hiển thị ở mục Tin tức công nghệ',
			'item'      => 'bài viết',
			'prefix'    => 'TT',
			'search'    => array('t.title', 't.introtext'),
			'search_ph' => 'Tìm tiêu đề bài viết...',
			'filters'   => array(
				'status' => array('Mọi trạng thái', array('1' => 'Đang hiển thị', '0' => 'Bản nháp / ẩn'), function ($db, $v) { $db->where('t.status', (int) $v); }),
			),
			'sorts'     => array('newest' => array('Mới nhất', 't.created DESC'), 'oldest' => array('Cũ nhất', 't.created ASC'), 'title' => array('Tiêu đề A → Z', 't.title ASC')),
			'columns'   => array(
				array('Mã', function ($r) { return '<span class="adm-id">TT'.str_pad($r['id'], 4, '0', STR_PAD_LEFT).'</span>'; }),
				array('Bài viết', function ($r) {
					$img = $r['img'] && is_file(FCPATH.'public/images/posts/'.$r['img']) ? 'public/images/posts/'.$r['img'] : 'public/images/no-image.svg';
					return '<div class="adm-user"><img class="adm-thumb adm-thumb--wide" src="'.e($img).'"><div style="max-width:520px"><span class="adm-cell-main">'.e($r['title']).'</span><span class="adm-cell-sub">'.e(mb_strimwidth(strip_tags(html_entity_decode($r['introtext'], ENT_QUOTES, 'UTF-8')), 0, 110, '…')).'</span></div></div>';
				}),
				array('Tác giả', function ($r) { return e($r['created_by']); }),
				array('Ngày đăng', function ($r) { return '<span class="nowrap">'.vn_date($r['created']).'</span>'; }, 'nowrap'),
			),
			'status_label' => 'Hiển thị',
			'admin_only' => FALSE,
			'fields'    => array(
				'title'     => array('Tiêu đề bài viết', 'text', 'trim|required|max_length[255]', array(), '', 12),
				'introtext' => array('Đoạn giới thiệu', 'textarea', 'trim|required', array('rows' => 3), 'Hiển thị ở danh sách tin tức', 12),
				'fulltext'  => array('Nội dung bài viết', 'editor', 'required', array(), '', 12),
				'img'       => array('Ảnh đại diện', 'image', '', array('dir' => 'public/images/posts/', 'wide' => TRUE), 'Tỷ lệ 16:9, tối đa 5MB', 8),
				'status'    => array('Hiển thị bài viết', 'checkbox', '', array(), '', 4),
			),
			'actions'   => function ($r) { return '<a class="btn adm-icon-btn" target="_blank" href="'.e(base_url('tin-tuc/'.$r['alias'])).'" title="Xem trên web"><i class="fa fa-external-link"></i></a>'; },
		);
	}

	protected function before_save(array $data, $row)
	{
		$this->load->library('alias');
		$data['alias'] = $this->alias->str_alias($data['title']);
		$data['modified'] = date('Y-m-d H:i:s');
		$data['modified_by'] = $this->user['fullname'];
		if ( ! $row)
		{
			$data['created'] = $data['modified'];
			$data['created_by'] = $this->user['fullname'];
			if (empty($data['img'])) $data['img'] = '';
		}
		return $data;
	}
}
