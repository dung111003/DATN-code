<?php defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {}

/**
 * Controller cơ sở cho trang quản trị: bắt buộc đăng nhập, cung cấp $this->data['user'].
 */
class Admin_Controller extends CI_Controller {

	protected $data = array();
	protected $user;

	public function __construct()
	{
		parent::__construct();
		$this->user = $this->session->userdata('sessionadmin');
		if ( ! $this->user)
		{
			redirect('admin/user/login');
		}
		$this->data['user'] = $this->user;
	}

	protected function is_admin()
	{
		return (int) $this->user['role'] === 1;
	}

	/** Chặn nhân viên (role 2) với chức năng chỉ dành cho quản trị */
	protected function require_admin()
	{
		if ( ! $this->is_admin())
		{
			redirect('admin/E403/index');
		}
	}

	protected function render($view, $title)
	{
		$this->data['view'] = $view;
		$this->data['title'] = $title;
		$this->load->view('backend/layout', $this->data);
	}

	protected function per_page()
	{
		$n = (int) $this->input->get('per_page');
		return in_array($n, array(15, 20, 50, 100)) ? $n : 15;
	}

	protected function page()
	{
		return max(1, (int) $this->input->get('page'));
	}
}

/**
 * CRUD quản trị dùng chung: danh sách (tìm kiếm, lọc, sắp xếp, phân trang), thêm / sửa (form tự sinh),
 * bật/tắt trạng thái, thùng rác, khôi phục, xóa vĩnh viễn.
 * Lớp con khai báo cấu hình trong config() .
 */
abstract class Admin_Crud extends Admin_Controller {

	/** @var array cấu hình */
	protected $c;

	abstract protected function config();

	public function __construct()
	{
		parent::__construct();
		$this->c = array_merge(array(
			'table'      => '',
			'base'       => '',            // VD: admin/category
			'title'      => '',
			'subtitle'   => '',
			'item'       => 'bản ghi',
			'prefix'     => '',            // tiền tố mã hiển thị: DM0001
			'search'     => array(),       // cột tìm kiếm LIKE
			'search_ph'  => 'Tìm kiếm...',
			'filters'    => array(),       // key => array(label, options, callback($db, $value))
			'sorts'      => array('newest' => array('Mới nhất', 'id DESC'), 'oldest' => array('Cũ nhất', 'id ASC')),
			'columns'    => array(),       // array(label, callable($row) => html, class)
			'fields'     => array(),       // name => array(label, type, rules, options, help, width)
			'trash'      => TRUE,
			'status'     => TRUE,
			'status_label' => 'Hiển thị',
			'admin_only' => TRUE,          // thêm / sửa chỉ quản trị viên
			'can_insert' => TRUE,
			'kpis'       => NULL,          // callable() => array(array(label, value, icon, class))
			'actions'    => NULL,          // callable($row) => html (thêm nút)
			'select'     => '*',
			'joins'      => array(),
			'export'     => NULL,          // callable($rows) => xuất file
		), $this->config());
		$this->data['com'] = isset($this->c['com']) ? $this->c['com'] : basename($this->c['base']);
		$this->data['c'] = $this->c;
	}

	protected function apply_list_query($trash)
	{
		$c = $this->c;
		$this->db->from($c['table'].' t');
		foreach ($c['joins'] as $j) $this->db->join($j[0], $j[1], 'left');
		if ($c['trash']) $this->db->where('t.trash', $trash);
		$q = trim((string) $this->input->get('q'));
		if ($q !== '' && $c['search'])
		{
			$this->db->group_start();
			foreach ($c['search'] as $i => $col) $i ? $this->db->or_like($col, $q) : $this->db->like($col, $q);
			$this->db->group_end();
		}
		foreach ($c['filters'] as $key => $flt)
		{
			$v = $this->input->get($key);
			if ($v !== NULL && $v !== '') call_user_func($flt[2], $this->db, $v);
		}
	}

	public function index()
	{
		$this->listing(1);
	}

	public function recyclebin()
	{
		if ( ! $this->c['trash']) show_404();
		$this->listing(0);
	}

	protected function listing($trash)
	{
		$c = $this->c;
		$per = $this->per_page();
		$this->apply_list_query($trash);
		$total = $this->db->count_all_results();
		$page = min($this->page(), max(1, (int) ceil($total / $per)));
		$sort = $this->input->get('sort');
		$order = isset($c['sorts'][$sort]) ? $c['sorts'][$sort][1] : reset($c['sorts'])[1];
		$this->db->select($c['select'], FALSE);
		$this->apply_list_query($trash);
		$this->db->order_by($order, '', FALSE)->limit($per, ($page - 1) * $per);
		$this->data['list'] = $this->db->get()->result_array();
		$this->data['total'] = $total;
		$this->data['offset'] = ($page - 1) * $per;
		$base = $c['base'].($trash ? '' : '/recyclebin');
		$this->data['list_base'] = $base;
		$this->data['pagination'] = paginate($total, $per, $page, $base);
		$this->data['is_trash'] = ! $trash;
		$this->data['trash_count'] = $c['trash'] ? $this->db->where('trash', 0)->count_all_results($c['table']) : 0;
		$this->data['kpis'] = ($trash && $c['kpis']) ? call_user_func($c['kpis']) : array();
		$this->data['view_path'] = 'backend/components/crud/list';
		$this->render('list', $trash ? $c['title'] : 'Thùng rác · '.$c['title']);
	}

	public function export()
	{
		if ( ! $this->c['export']) show_404();
		$this->db->select($this->c['select'], FALSE);
		$this->apply_list_query(1);
		$sort = $this->input->get('sort');
		$order = isset($this->c['sorts'][$sort]) ? $this->c['sorts'][$sort][1] : reset($this->c['sorts'])[1];
		$this->db->order_by($order, '', FALSE);
		call_user_func($this->c['export'], $this->db->get()->result_array());
	}

	protected function find($id)
	{
		return $this->db->where('id', (int) $id)->get($this->c['table'])->row_array();
	}

	/** Chuẩn bị dữ liệu trước khi lưu (lớp con ghi đè để thêm alias, thời gian...) */
	protected function before_save(array $data, $row)
	{
		return $data;
	}

	protected function after_save($id, array $data, $row) {}

	protected function form($row)
	{
		$c = $this->c;
		if ($c['admin_only']) $this->require_admin();
		foreach ($c['fields'] as $name => $f)
		{
			if ( ! empty($f[2]) && $f[1] !== 'image')
			{
				$rules = is_callable($f[2]) ? call_user_func($f[2], $row) : $f[2];
				if ($rules) $this->form_validation->set_rules($name, $f[0], $rules);
			}
		}
		$this->form_validation->set_message('required', '{field} không được để trống.');
		$this->form_validation->set_message('is_unique', '{field} đã tồn tại.');
		if ($this->input->method() === 'post' && ( ! $this->has_rules() || $this->form_validation->run() === TRUE))
		{
			$data = array();
			foreach ($c['fields'] as $name => $f)
			{
				if ($f[1] === 'image')
				{
					$file = $this->upload_image($name, isset($f[3]['dir']) ? $f[3]['dir'] : 'public/images/');
					if ($file) $data[$name] = $file;
					continue;
				}
				if ($f[1] === 'checkbox') { $data[$name] = $this->input->post($name) ? 1 : 0; continue; }
				if ($f[1] === 'password') { if ($this->input->post($name) !== '') $data[$name] = $this->input->post($name); continue; }
				if ($f[1] === 'html') continue;
				$data[$name] = $f[1] === 'editor' ? (string) $this->input->post($name) : (string) $this->input->post($name, TRUE);
			}
			$data = $this->before_save($data, $row);
			if ($data !== FALSE)
			{
				if ($row)
				{
					$this->db->where('id', $row['id'])->update($c['table'], $data);
					$id = $row['id'];
				}
				else
				{
					if ($c['trash']) $data += array('trash' => 1);
					$this->db->insert($c['table'], $data);
					$id = $this->db->insert_id();
				}
				$this->after_save($id, $data, $row);
				$this->session->set_flashdata('success', ($row ? 'Đã cập nhật ' : 'Đã thêm ').$c['item']);
				redirect($c['base']);
			}
		}
		$this->data['row'] = $row;
		$this->data['view_path'] = 'backend/components/crud/form';
		$this->render('form', ($row ? 'Cập nhật ' : 'Thêm ').$c['item']);
	}

	protected function has_rules()
	{
		foreach ($this->c['fields'] as $f) if ( ! empty($f[2]) && $f[1] !== 'image') return TRUE;
		return FALSE;
	}

	protected function upload_image($field, $dir)
	{
		if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return NULL;
		$ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
		if ( ! in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp')) || ! @getimagesize($_FILES[$field]['tmp_name']) || $_FILES[$field]['size'] > 5 * 1024 * 1024) return NULL;
		$file = md5(uniqid('', TRUE)).'.'.$ext;
		return move_uploaded_file($_FILES[$field]['tmp_name'], FCPATH.$dir.$file) ? $file : NULL;
	}

	public function insert()
	{
		if ( ! $this->c['can_insert']) show_404();
		$this->form(NULL);
	}

	public function update($id = 0)
	{
		$row = $this->find($id);
		if ( ! $row) show_404();
		$this->form($row);
	}

	public function status($id = 0)
	{
		$row = $this->find($id);
		if ($row && $this->c['status'])
		{
			$this->db->where('id', $row['id'])->update($this->c['table'], array('status' => (int) $row['status'] === 1 ? 0 : 1));
			$this->session->set_flashdata('success', 'Đã cập nhật trạng thái');
		}
		redirect($this->input->server('HTTP_REFERER') ?: $this->c['base']);
	}

	/** Lớp con trả về chuỗi lỗi nếu không được xóa */
	protected function can_trash($row)
	{
		return TRUE;
	}

	public function trash($id = 0)
	{
		$row = $this->find($id);
		if ($row)
		{
			$check = $this->can_trash($row);
			if ($check !== TRUE)
			{
				$this->session->set_flashdata('error', $check);
			}
			elseif ($this->c['trash'])
			{
				$this->db->where('id', $row['id'])->update($this->c['table'], array('trash' => 0));
				$this->session->set_flashdata('success', 'Đã chuyển '.$this->c['item'].' vào thùng rác');
			}
			else
			{
				$this->require_admin();
				$this->db->where('id', $row['id'])->delete($this->c['table']);
				$this->session->set_flashdata('success', 'Đã xóa '.$this->c['item']);
			}
		}
		redirect($this->input->server('HTTP_REFERER') ?: $this->c['base']);
	}

	public function restore($id = 0)
	{
		$this->db->where('id', (int) $id)->update($this->c['table'], array('trash' => 1));
		$this->session->set_flashdata('success', 'Đã khôi phục '.$this->c['item']);
		redirect($this->c['base'].'/recyclebin');
	}

	public function delete($id = 0)
	{
		$this->require_admin();
		$row = $this->find($id);
		$check = $row ? $this->can_trash($row) : TRUE;
		if ($check !== TRUE)
		{
			$this->session->set_flashdata('error', $check);
		}
		elseif ($row)
		{
			$this->db->where('id', $row['id'])->delete($this->c['table']);
			$this->session->set_flashdata('success', 'Đã xóa vĩnh viễn '.$this->c['item']);
		}
		redirect($this->c['base'].'/recyclebin');
	}

	/** Helper hiển thị mã: DM0012 */
	protected function code($id)
	{
		return '<span class="adm-id">'.$this->c['prefix'].str_pad($id, 4, '0', STR_PAD_LEFT).'</span>';
	}
}
