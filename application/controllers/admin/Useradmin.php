<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Useradmin extends Admin_Crud {

	protected function config()
	{
		$groups = array();
		foreach ($this->db->where('trash', 1)->get('db_usergroup')->result_array() as $g) $groups[$g['id']] = (int) $g['id'] === 1 ? 'Quản trị viên' : 'Nhân viên';
		$self = $this;
		return array(
			'table'     => 'db_user',
			'base'      => 'admin/useradmin',
			'title'     => 'Tài khoản nhân viên',
			'subtitle'  => 'Phân quyền quản trị viên / nhân viên',
			'item'      => 'nhân viên',
			'prefix'    => 'NV',
			'search'    => array('t.fullname', 't.username', 't.email', 't.phone'),
			'search_ph' => 'Tìm tên, tài khoản, email...',
			'filters'   => array(
				'role' => array('Mọi vai trò', $groups, function ($db, $v) { $db->where('t.role', (int) $v); }),
			),
			'sorts'     => array('newest' => array('Mới nhất', 't.id DESC'), 'name' => array('Tên A → Z', 't.fullname ASC')),
			'columns'   => array(
				array('Mã', function ($r) { return '<span class="adm-id">NV'.str_pad($r['id'], 3, '0', STR_PAD_LEFT).'</span>'; }),
				array('Nhân viên', function ($r) {
					$img = $r['img'] && is_file(FCPATH.'public/images/admin/'.$r['img']) ? 'public/images/admin/'.$r['img'] : 'public/images/admin/user.png';
					return '<div class="adm-user"><img src="'.e($img).'" style="width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid #e5e9f0"><div><span class="adm-cell-main">'.e($r['fullname']).'</span><span class="adm-cell-sub">@'.e($r['username']).'</span></div></div>';
				}, 'nowrap'),
				array('Liên hệ', function ($r) { return e($r['email']).'<span class="adm-cell-sub">'.e($r['phone']).'</span>'; }),
				array('Vai trò', function ($r) { return (int) $r['role'] === 1 ? '<span class="st-badge st-danger"><i class="fa fa-shield"></i> Quản trị viên</span>' : '<span class="st-badge st-info"><i class="fa fa-user"></i> Nhân viên</span>'; }),
				array('Ngày tạo', function ($r) { return vn_date($r['created'], 'd/m/Y'); }, 'nowrap'),
			),
			'status_label' => 'Hoạt động',
			'fields'    => array(
				'fullname' => array('Họ và tên', 'text', 'trim|required|max_length[255]'),
				'username' => array('Tên đăng nhập', 'text', function ($row) { return 'trim|required|min_length[5]|max_length[50]|alpha_dash'.($row ? '' : '|is_unique[db_user.username]'); }),
				'email'    => array('Email', 'email', 'trim|required|valid_email'),
				'phone'    => array('Số điện thoại', 'tel', 'trim|required|max_length[15]'),
				'password' => array('Mật khẩu', 'password', function ($row) { return $row ? 'min_length[6]' : 'required|min_length[6]'; }, array(), 'Để trống nếu không đổi mật khẩu'),
				'role'     => array('Vai trò', 'select', 'required', array('items' => $groups, 'default' => 2)),
				'gender'   => array('Giới tính', 'select', '', array('items' => array('1' => 'Nam', '0' => 'Nữ'))),
				'address'  => array('Địa chỉ', 'text', 'trim|max_length[255]'),
				'img'      => array('Ảnh đại diện', 'image', '', array('dir' => 'public/images/admin/'), '', 8),
				'status'   => array('Cho phép đăng nhập', 'checkbox', '', array(), '', 4),
			),
		);
	}

	public function __construct()
	{
		parent::__construct();
		// Nhân viên chỉ được sửa hồ sơ của chính mình
		$method = $this->router->fetch_method();
		$id = (int) $this->uri->segment(4);
		if ( ! $this->is_admin() && ! ($method === 'update' && $id === (int) $this->user['id']))
		{
			redirect('admin/E403/index');
		}
		if ( ! $this->is_admin())
		{
			unset($this->c['fields']['role'], $this->c['fields']['status']);
			$this->c['admin_only'] = FALSE;
		}
	}

	protected function before_save(array $data, $row)
	{
		if (isset($data['password'])) $data['password'] = sha1($data['password']);
		if ( ! $row)
		{
			$data['created'] = date('Y-m-d H:i:s');
			if (empty($data['img'])) $data['img'] = '';
		}
		// Không cho tự hạ quyền / khóa chính mình
		if ($row && (int) $row['id'] === (int) $this->user['id'])
		{
			unset($data['role']);
			$data['status'] = 1;
		}
		return $data;
	}

	protected function after_save($id, array $data, $row)
	{
		if ((int) $id === (int) $this->user['id'])
		{
			$this->session->set_userdata('sessionadmin', $this->db->where('id', $id)->get('db_user')->row_array());
		}
	}

	protected function can_trash($row)
	{
		if ((int) $row['id'] === (int) $this->user['id']) return 'Không thể xóa tài khoản đang đăng nhập.';
		if ((int) $row['id'] === 1) return 'Không thể xóa tài khoản quản trị gốc.';
		return TRUE;
	}
}
