<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Product extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Mcatalog');
		$this->data['com'] = 'product';
	}

	protected function filters($trash = 1)
	{
		$g = $this->input->get() ?: array();
		$f = $this->Mcatalog->parse_filters($g);
		$f['trash'] = $trash;
		$f['status'] = isset($g['status']) ? (string) $g['status'] : '';
		$f['stock'] = isset($g['stock']) ? (string) $g['stock'] : '';
		$f['cat'] = isset($g['cat']) ? (int) $g['cat'] : 0;
		if ($f['cat']) $f['cat_ids'] = $this->Mcatalog->category_ids_with_children($f['cat']);
		$sorts = array('newest', 'oldest', 'price_asc', 'price_desc', 'bestseller', 'stock_asc', 'name_asc', 'discount', 'rating');
		$f['sort'] = (isset($g['sort']) && in_array($g['sort'], $sorts)) ? $g['sort'] : 'newest';
		return $f;
	}

	public function index()
	{
		$f = $this->filters();
		$per = $this->per_page();
		$total = $this->Mcatalog->count($f, TRUE);
		$page = min($this->page(), max(1, (int) ceil($total / $per)));
		$this->data['f'] = $f;
		$this->data['list'] = $this->Mcatalog->products($f, $per, ($page - 1) * $per, TRUE);
		$this->data['total'] = $total;
		$this->data['offset'] = ($page - 1) * $per;
		$this->data['pagination'] = paginate($total, $per, $page, 'admin/product');
		$this->data['tree'] = $this->Mcatalog->category_tree();
		$this->data['producers'] = $this->Mcatalog->producers();
		$this->data['stats'] = $this->db->query('SELECT COUNT(*) total, SUM(status = 1) active, SUM(number - number_buy <= 0) out_stock,
			SUM(number - number_buy BETWEEN 1 AND 10) low_stock, SUM(sale > 0) on_sale FROM db_product WHERE trash = 1')->row_array();
		$this->data['trash_count'] = $this->db->where('trash', 0)->count_all_results('db_product');
		$this->render('index', 'Quản lý sản phẩm');
	}

	public function export()
	{
		$f = $this->filters();
		$list = $this->Mcatalog->products($f, 100000, 0, TRUE);
		$this->load->library('Xlsx_writer');
		$this->load->library('Report_excel');
		$this->report_excel->products_workbook($list, $this->user)->download('san-pham-'.date('Ymd-His').'.xlsx');
	}

	// ----------------- FORM -----------------

	protected function rules($id = 0)
	{
		$this->form_validation->set_rules('name', 'Tên sản phẩm', 'trim|required|max_length[255]|callback_name_unique['.$id.']');
		$this->form_validation->set_rules('catid', 'Danh mục', 'required|integer');
		$this->form_validation->set_rules('producer', 'Nhà cung cấp', 'required|integer');
		$this->form_validation->set_rules('price', 'Giá gốc', 'required|integer|greater_than[0]');
		$this->form_validation->set_rules('sale', 'Khuyến mãi', 'integer|greater_than_equal_to[0]|less_than[100]');
		$this->form_validation->set_rules('number', 'Số lượng nhập', 'integer|greater_than_equal_to[0]');
		$this->form_validation->set_message('required', '{field} không được để trống.');
	}

	public function name_unique($name, $id)
	{
		if ($this->db->where('name', $name)->where('id !=', (int) $id)->count_all_results('db_product') > 0)
		{
			$this->form_validation->set_message('name_unique', 'Tên sản phẩm đã tồn tại.');
			return FALSE;
		}
		return TRUE;
	}

	protected function upload_dir()
	{
		return FCPATH.'public/images/products/';
	}

	/** Upload 1 file theo tên input (hoặc phần tử $i của input mảng) */
	protected function upload_one($field, $i = NULL)
	{
		$f = $_FILES[$field];
		$name = $i === NULL ? $f['name'] : $f['name'][$i];
		$tmp = $i === NULL ? $f['tmp_name'] : $f['tmp_name'][$i];
		$err = $i === NULL ? $f['error'] : $f['error'][$i];
		$size = $i === NULL ? $f['size'] : $f['size'][$i];
		if ($err !== UPLOAD_ERR_OK || ! is_uploaded_file($tmp) || $size > 5 * 1024 * 1024) return NULL;
		$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
		if ( ! in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp')) || ! @getimagesize($tmp)) return NULL;
		$file = md5(uniqid('', TRUE).$name).'.'.$ext;
		return move_uploaded_file($tmp, $this->upload_dir().$file) ? $file : NULL;
	}

	protected function payload()
	{
		$this->load->library('alias');
		$price = (int) $this->input->post('price');
		$sale = (int) $this->input->post('sale');
		return array(
			'catid'      => (int) $this->input->post('catid'),
			'producer'   => (int) $this->input->post('producer'),
			'name'       => trim($this->input->post('name')),
			'alias'      => $this->alias->str_alias($this->input->post('name')),
			'sortDesc'   => (string) $this->input->post('sortDesc'),
			'detail'     => (string) $this->input->post('detail'),
			'price'      => $price,
			'sale'       => $sale,
			'price_sale' => $sale > 0 ? (int) (round($price * (100 - $sale) / 100 / 1000) * 1000) : $price,
			'status'     => $this->input->post('status') ? 1 : 0,
			'modified'   => date('Y-m-d H:i:s'),
			'modified_by'=> (string) $this->user['id'],
		);
	}

	protected function handle_images($data, $row = NULL)
	{
		$gallery = $row ? array_values(array_filter(explode('#', (string) $row['img']))) : array();
		$remove = (array) $this->input->post('remove_img');
		$gallery = array_values(array_diff($gallery, $remove));
		if ( ! empty($_FILES['image_list']['name'][0]))
		{
			foreach ($_FILES['image_list']['name'] as $i => $n)
			{
				if ($file = $this->upload_one('image_list', $i)) $gallery[] = $file;
			}
		}
		if ( ! empty($_FILES['avatar']['name']) && ($file = $this->upload_one('avatar')))
		{
			$data['avatar'] = $file;
		}
		$avatar = isset($data['avatar']) ? $data['avatar'] : ($row ? $row['avatar'] : '');
		if ($avatar && ! in_array($avatar, $gallery)) array_unshift($gallery, $avatar);
		$data['img'] = implode('#', $gallery);
		return $data;
	}

	public function insert()
	{
		$this->require_admin();
		$this->rules();
		if ($this->form_validation->run() === TRUE)
		{
			$data = $this->handle_images($this->payload());
			$data += array('number' => (int) $this->input->post('number'), 'number_buy' => 0, 'created' => date('Y-m-d H:i:s'), 'created_by' => (string) $this->user['id'], 'trash' => 1);
			if (empty($data['avatar'])) $data['avatar'] = '';
			$this->db->insert('db_product', $data);
			$this->session->set_flashdata('success', 'Đã thêm sản phẩm "'.$data['name'].'"');
			redirect('admin/product');
		}
		$this->form_data(NULL);
		$this->render('form', 'Thêm sản phẩm mới');
	}

	public function update($id = 0)
	{
		$this->require_admin();
		$row = $this->db->where('id', (int) $id)->get('db_product')->row_array();
		if ( ! $row) show_404();
		$this->rules($id);
		if ($this->form_validation->run() === TRUE)
		{
			$data = $this->handle_images($this->payload(), $row);
			$this->db->where('id', $id)->update('db_product', $data);
			$this->session->set_flashdata('success', 'Đã cập nhật sản phẩm "'.$data['name'].'"');
			redirect($this->input->post('back') ?: 'admin/product');
		}
		$this->form_data($row);
		$this->render('form', 'Cập nhật sản phẩm');
	}

	protected function form_data($row)
	{
		$this->data['row'] = $row;
		$this->data['tree'] = $this->Mcatalog->category_tree();
		$this->data['producers'] = $this->Mcatalog->producers();
		if ($row)
		{
			$this->data['sold_stats'] = $this->db->query('SELECT COALESCE(SUM(d.count),0) qty, COALESCE(SUM(d.count*d.price),0) revenue, COUNT(DISTINCT d.orderid) orders
				FROM db_orderdetail d JOIN db_order o ON o.id = d.orderid WHERE d.productid = ? AND o.payment_status = 1', array((int) $row['id']))->row_array();
			$this->data['review'] = $this->Mcatalog->review_summary($row['id']);
		}
	}

	/** Nhập thêm hàng vào kho (POST number) */
	public function import($id = 0)
	{
		$n = (int) $this->input->post('number');
		$row = $this->db->where('id', (int) $id)->get('db_product')->row_array();
		if ($row && $n !== 0)
		{
			$this->db->set('number', 'GREATEST(number + ('.$n.'), number_buy)', FALSE)->set('modified', date('Y-m-d H:i:s'))->where('id', (int) $id)->update('db_product');
			$this->session->set_flashdata('success', ($n > 0 ? 'Đã nhập thêm ' : 'Đã điều chỉnh ').$n.' sản phẩm "'.$row['name'].'"');
		}
		redirect($this->input->server('HTTP_REFERER') ?: 'admin/product');
	}

	public function status($id = 0)
	{
		$row = $this->db->where('id', (int) $id)->get('db_product')->row_array();
		if ($row)
		{
			$this->db->where('id', $id)->update('db_product', array('status' => (int) $row['status'] === 1 ? 0 : 1));
			$this->session->set_flashdata('success', ((int) $row['status'] === 1 ? 'Đã ngừng bán: ' : 'Đã mở bán: ').$row['name']);
		}
		redirect($this->input->server('HTTP_REFERER') ?: 'admin/product');
	}

	// ----------------- THÙNG RÁC -----------------

	public function trash($id = 0)
	{
		$pending = $this->db->from('db_orderdetail d')->join('db_order o', 'o.id = d.orderid')
			->where('d.productid', (int) $id)->where_in('o.status', array(0, 1))->count_all_results();
		if ($pending > 0)
		{
			$this->session->set_flashdata('error', 'Sản phẩm đang có trong '.$pending.' đơn hàng chưa hoàn tất, không thể xóa.');
		}
		else
		{
			$this->db->where('id', (int) $id)->update('db_product', array('trash' => 0));
			$this->session->set_flashdata('success', 'Đã chuyển sản phẩm vào thùng rác');
		}
		redirect($this->input->server('HTTP_REFERER') ?: 'admin/product');
	}

	public function recyclebin()
	{
		$f = $this->filters(0);
		$per = $this->per_page();
		$total = $this->Mcatalog->count($f, TRUE);
		$page = min($this->page(), max(1, (int) ceil($total / $per)));
		$this->data['f'] = $f;
		$this->data['list'] = $this->Mcatalog->products($f, $per, ($page - 1) * $per, TRUE);
		$this->data['total'] = $total;
		$this->data['offset'] = ($page - 1) * $per;
		$this->data['pagination'] = paginate($total, $per, $page, 'admin/product/recyclebin');
		$this->render('recyclebin', 'Thùng rác sản phẩm');
	}

	public function restore($id = 0)
	{
		$this->db->where('id', (int) $id)->update('db_product', array('trash' => 1));
		$this->session->set_flashdata('success', 'Đã khôi phục sản phẩm');
		redirect('admin/product/recyclebin');
	}

	public function delete($id = 0)
	{
		$this->require_admin();
		if ($this->db->where('productid', (int) $id)->count_all_results('db_orderdetail') > 0)
		{
			$this->session->set_flashdata('error', 'Sản phẩm đã phát sinh đơn hàng, chỉ có thể lưu trong thùng rác để giữ lịch sử.');
		}
		else
		{
			$this->db->where('product_id', (int) $id)->delete('db_review');
			$this->db->where('id', (int) $id)->delete('db_product');
			$this->session->set_flashdata('success', 'Đã xóa vĩnh viễn sản phẩm');
		}
		redirect('admin/product/recyclebin');
	}
}
