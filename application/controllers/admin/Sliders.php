<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Sliders extends Admin_Crud {

	protected function config()
	{
		return array(
			'table'     => 'db_slider',
			'base'      => 'admin/sliders',
			'title'     => 'Banner / Slider',
			'subtitle'  => 'Ảnh trình chiếu ở trang chủ',
			'item'      => 'banner',
			'prefix'    => 'BN',
			'search'    => array('t.name', 't.link'),
			'search_ph' => 'Tìm tên banner...',
			'sorts'     => array('newest' => array('Mới nhất', 't.id DESC'), 'oldest' => array('Cũ nhất', 't.id ASC')),
			'columns'   => array(
				array('Mã', function ($r) { return '<span class="adm-id">BN'.str_pad($r['id'], 3, '0', STR_PAD_LEFT).'</span>'; }),
				array('Hình ảnh', function ($r) {
					$img = $r['img'] && is_file(FCPATH.'public/images/banners/'.$r['img']) ? 'public/images/banners/'.$r['img'] : 'public/images/no-image.svg';
					return '<img src="'.e($img).'" style="width:220px;height:80px;object-fit:cover;border-radius:10px;border:1px solid #e5e9f0">';
				}),
				array('Tên banner', function ($r) { return '<span class="adm-cell-main">'.e($r['name']).'</span><span class="adm-cell-sub"><i class="fa fa-link"></i> '.e($r['link'] ?: '(không có liên kết)').'</span>'; }),
				array('Cập nhật', function ($r) { return vn_date($r['modified']).'<span class="adm-cell-sub">'.e($r['modified_by']).'</span>'; }, 'nowrap'),
			),
			'status_label' => 'Hiển thị',
			'fields'    => array(
				'name'   => array('Tên banner', 'text', 'trim|required|max_length[255]'),
				'link'   => array('Liên kết khi bấm vào', 'text', 'trim|max_length[255]', array('placeholder' => 'VD: san-pham?sale=1')),
				'img'    => array('Ảnh banner', 'image', '', array('dir' => 'public/images/banners/', 'wide' => TRUE), 'Khuyến nghị 1200 × 420 px', 8),
				'status' => array('Hiển thị trên trang chủ', 'checkbox', '', array(), '', 4),
			),
		);
	}

	protected function before_save(array $data, $row)
	{
		$data['modified'] = date('Y-m-d H:i:s');
		$data['modified_by'] = $this->user['fullname'];
		if ( ! $row)
		{
			if (empty($data['img']))
			{
				$this->session->set_flashdata('error', 'Vui lòng chọn ảnh banner.');
				redirect('admin/sliders/insert');
			}
			$data['created'] = $data['modified'];
			$data['created_by'] = $this->user['fullname'];
		}
		return $data;
	}
}
