<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Producer extends Admin_Crud {

	protected function config()
	{
		return array(
			'table'     => 'db_producer',
			'base'      => 'admin/producer',
			'title'     => 'Nhà cung cấp',
			'subtitle'  => 'Đối tác cung ứng hàng hóa',
			'item'      => 'nhà cung cấp',
			'prefix'    => 'NCC',
			'select'    => 't.*, (SELECT COUNT(*) FROM db_product p WHERE p.producer = t.id AND p.trash = 1) AS products,
				(SELECT COALESCE(SUM(p.number - p.number_buy),0) FROM db_product p WHERE p.producer = t.id AND p.trash = 1) AS stock,
				(SELECT COALESCE(SUM(d.count * d.price),0) FROM db_orderdetail d JOIN db_order o ON o.id = d.orderid JOIN db_product p ON p.id = d.productid WHERE p.producer = t.id AND o.payment_status = 1) AS revenue',
			'search'    => array('t.name', 't.code', 't.keyword'),
			'search_ph' => 'Tìm tên, mã nhà cung cấp...',
			'sorts'     => array(
				'name'     => array('Tên A → Z', 't.name ASC'),
				'revenue'  => array('Doanh thu cao nhất', 'revenue DESC'),
				'products' => array('Nhiều sản phẩm nhất', 'products DESC'),
				'newest'   => array('Mới thêm', 't.id DESC'),
			),
			'filters'   => array(
				'status' => array('Mọi trạng thái', array('1' => 'Đang hợp tác', '0' => 'Ngừng hợp tác'), function ($db, $v) { $db->where('t.status', (int) $v); }),
			),
			'columns'   => array(
				array('Mã', function ($r) { return '<span class="adm-id">NCC'.str_pad($r['id'], 3, '0', STR_PAD_LEFT).'</span>'; }),
				array('Nhà cung cấp', function ($r) { return '<div class="adm-user"><span class="adm-avatar" style="background:linear-gradient(135deg,#60a5fa,#2563eb)">'.e(mb_strtoupper(mb_substr($r['name'], 0, 1))).'</span><div><span class="adm-cell-main">'.e($r['name']).'</span><span class="adm-cell-sub">Mã: '.e($r['code']).'</span></div></div>'; }),
				array('Từ khóa', function ($r) { return '<span class="text-muted">'.e($r['keyword']).'</span>'; }),
				array('Sản phẩm', function ($r) { return '<a href="admin/product?producer%5B%5D='.(int) $r['id'].'"><b>'.(int) $r['products'].'</b></a>'; }, 'center'),
				array('Tồn kho', function ($r) { return number_format($r['stock']); }, 'center'),
				array('Doanh thu', function ($r) { return '<span class="adm-money">'.money($r['revenue']).'</span>'; }, 'num'),
			),
			'status_label' => 'Hợp tác',
			'fields'    => array(
				'name'    => array('Tên nhà cung cấp', 'text', 'trim|required|max_length[255]'),
				'code'    => array('Mã nhà cung cấp', 'text', 'trim|required|max_length[100]', array('placeholder' => 'VD: FPT')),
				'keyword' => array('Từ khóa / ghi chú', 'textarea', 'trim|max_length[255]', array('rows' => 2), '', 12),
				'status'  => array('Đang hợp tác', 'checkbox'),
			),
		);
	}

	protected function before_save(array $data, $row)
	{
		$data['modified'] = date('Y-m-d H:i:s');
		$data['modified_by'] = (int) $this->user['id'];
		if ( ! $row)
		{
			$data['created_at'] = $data['modified'];
			$data['created_by'] = (int) $this->user['id'];
		}
		return $data;
	}

	protected function can_trash($row)
	{
		$n = $this->db->where('producer', $row['id'])->where('trash', 1)->count_all_results('db_product');
		return $n ? 'Nhà cung cấp đang có '.$n.' sản phẩm, không thể xóa.' : TRUE;
	}
}
