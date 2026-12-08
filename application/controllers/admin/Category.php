<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Category extends Admin_Crud {

	protected function config()
	{
		$roots = array('0' => '— Danh mục gốc —');
		foreach ($this->db->where('parentid', 0)->where('trash', 1)->order_by('orders')->get('db_category')->result_array() as $r) $roots[$r['id']] = $r['name'];
		$self = $this;
		return array(
			'table'     => 'db_category',
			'base'      => 'admin/category',
			'title'     => 'Danh mục sản phẩm',
			'subtitle'  => 'Cây danh mục 2 cấp hiển thị trên menu website',
			'item'      => 'danh mục',
			'prefix'    => 'DM',
			'select'    => 't.*, pc.name AS parent_name, (SELECT COUNT(*) FROM db_product p WHERE p.trash = 1 AND (p.catid = t.id OR p.catid IN (SELECT c2.id FROM db_category c2 WHERE c2.parentid = t.id))) AS products, (SELECT COUNT(*) FROM db_category c3 WHERE c3.parentid = t.id AND c3.trash = 1) AS children',
			'joins'     => array(array('db_category pc', 'pc.id = t.parentid')),
			'search'    => array('t.name', 't.link'),
			'search_ph' => 'Tìm tên danh mục...',
			'filters'   => array(
				'parent' => array('Mọi cấp danh mục', $roots, function ($db, $v) { $db->where('t.parentid', (int) $v); }),
			),
			'sorts'     => array(
				'tree'     => array('Theo cây danh mục', 'COALESCE(NULLIF(t.parentid,0), t.id) ASC, t.parentid ASC, t.orders + 0 ASC'),
				'name'     => array('Tên A → Z', 't.name ASC'),
				'products' => array('Nhiều sản phẩm nhất', 'products DESC'),
				'newest'   => array('Mới tạo', 't.id DESC'),
			),
			'columns'   => array(
				array('Mã', function ($r) use ($self) { return '<span class="adm-id">DM'.str_pad($r['id'], 4, '0', STR_PAD_LEFT).'</span>'; }),
				array('Tên danh mục', function ($r) {
					$pad = (int) $r['parentid'] > 0 ? '<span style="color:#cbd5e1;margin-right:6px">└──</span>' : '<i class="fa fa-folder" style="color:#eda100;margin-right:6px"></i>';
					return $pad.'<b>'.e($r['name']).'</b><span class="adm-cell-sub" style="margin-left:'.((int) $r['parentid'] > 0 ? 34 : 22).'px">/san-pham/'.e($r['link']).'</span>';
				}),
				array('Danh mục cha', function ($r) { return $r['parent_name'] ? '<span class="st-badge st-muted">'.e($r['parent_name']).'</span>' : '<span class="st-badge st-violet">Gốc</span>'; }),
				array('Danh mục con', function ($r) { return (int) $r['children'] ?: '<span class="text-muted">—</span>'; }, 'center'),
				array('Sản phẩm', function ($r) { return '<a href="admin/product?cat='.(int) $r['id'].'"><b>'.(int) $r['products'].'</b></a>'; }, 'center'),
				array('Thứ tự', function ($r) { return e($r['orders']); }, 'center'),
				array('Cập nhật', function ($r) { return '<span class="adm-cell-sub" style="margin:0">'.vn_date($r['updated_at']).'</span>'; }, 'nowrap'),
			),
			'fields'    => array(
				'name'     => array('Tên danh mục', 'text', 'trim|required|max_length[50]'),
				'parentid' => array('Danh mục cha', 'select', 'required', array('items' => $roots)),
				'orders'   => array('Thứ tự hiển thị', 'number', 'integer', array('default' => 1), 'Số nhỏ hiển thị trước', 3),
				'status'   => array('Hiển thị trên website', 'checkbox', '', array(), '', 3),
			),
			'actions'   => function ($r) { return '<a class="btn adm-icon-btn" target="_blank" href="'.e(base_url('san-pham/'.$r['link'])).'" title="Xem trên web"><i class="fa fa-external-link"></i></a>'; },
		);
	}

	protected function before_save(array $data, $row)
	{
		$this->load->library('alias');
		$data['link'] = $this->alias->str_alias($data['name']);
		$dup = $this->db->where('link', $data['link'])->where('id !=', $row ? (int) $row['id'] : 0)->count_all_results('db_category');
		if ($dup)
		{
			$this->data['form_error'] = TRUE;
			$this->session->set_flashdata('error', 'Danh mục "'.$data['name'].'" đã tồn tại.');
			redirect($this->c['base'].($row ? '/update/'.$row['id'] : '/insert'));
		}
		if ($row && (int) $data['parentid'] === (int) $row['id']) $data['parentid'] = 0;
		$data['level'] = (int) $data['parentid'] > 0 ? 2 : 1;
		$data['updated_at'] = date('Y-m-d H:i:s');
		$data['updated_by'] = (string) $this->user['id'];
		if ( ! $row)
		{
			$data['created_at'] = $data['updated_at'];
			$data['created_by'] = (string) $this->user['id'];
		}
		return $data;
	}

	protected function can_trash($row)
	{
		$children = $this->db->where('parentid', $row['id'])->where('trash', 1)->count_all_results('db_category');
		if ($children) return 'Danh mục còn '.$children.' danh mục con, vui lòng xử lý trước.';
		$products = $this->db->where('catid', $row['id'])->where('trash', 1)->count_all_results('db_product');
		if ($products) return 'Danh mục đang có '.$products.' sản phẩm, không thể xóa.';
		return TRUE;
	}
}
