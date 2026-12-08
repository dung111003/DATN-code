<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sanpham extends CI_Controller {

	const PER_PAGE = 16;

	function __construct()
	{
		parent::__construct();
		$this->load->model('Mcatalog');
		$this->load->library('Shopcart');
		$this->data['com'] = 'sanpham';
	}

	/** Tất cả sản phẩm (có bộ lọc) */
	public function index()
	{
		$this->listing('Tất cả sản phẩm', 'san-pham', NULL);
	}

	/** Sản phẩm theo danh mục: /san-pham/{link} */
	public function category($link = '')
	{
		$cat = $this->Mcatalog->category_by_link($link);
		if ( ! $cat) show_404();
		$this->listing($cat['name'], 'san-pham/'.$cat['link'], $cat);
	}

	/** Tìm kiếm: /tim-kiem?q=...  (giữ tương thích ?search=) */
	public function search()
	{
		$q = trim((string) ($this->input->get('q') ?: $this->input->get('search')));
		$cat = NULL;
		if ($this->input->get('cat')) $cat = $this->Mcatalog->category_by_link($this->input->get('cat'));
		$this->listing($q !== '' ? 'Kết quả tìm kiếm "'.$q.'"' : 'Tìm kiếm sản phẩm', 'tim-kiem', $cat, TRUE);
	}

	protected function listing($title, $base, $cat, $is_search = FALSE)
	{
		$f = $this->Mcatalog->parse_filters($this->input->get() ?: array());
		if ($cat)
		{
			$f['cat_ids'] = $this->Mcatalog->category_ids_with_children($cat['id']);
		}
		$page = max(1, (int) $this->input->get('page'));
		$total = $this->Mcatalog->count($f);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($page, $pages);

		$this->data['filters'] = $f;
		$this->data['category'] = $cat;
		$this->data['parent'] = ($cat && (int) $cat['parentid'] > 0) ? $this->Mcatalog->category($cat['parentid']) : NULL;
		$this->data['tree'] = $this->Mcatalog->category_tree();
		$this->data['producers'] = $this->Mcatalog->producer_facets($f);
		$this->data['list'] = $this->Mcatalog->products($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
		$this->data['total'] = $total;
		$this->data['page'] = $page;
		$this->data['base'] = $base;
		$this->data['is_search'] = $is_search;
		$this->data['pagination'] = paginate($total, self::PER_PAGE, $page, $base);
		$this->data['heading'] = $title;
		$this->data['title'] = $title.' - '.shop_name();
		$this->data['view'] = 'listing';

		if ($this->input->is_ajax_request() && $this->input->get('partial'))
		{
			$this->load->view('frontend/components/sanpham/_grid', $this->data);
			return;
		}
		$this->load->view('frontend/layout', $this->data);
	}

	public function detail($link = '')
	{
		$row = $this->Mcatalog->product_by_alias($link);
		if ( ! $row || (int) $row['status'] !== 1 && ! $this->session->userdata('sessionadmin'))
		{
			show_404();
		}
		$this->data['row'] = $row;
		$this->data['images'] = array_values(array_filter(array_map('trim', explode('#', (string) $row['img']))));
		if (empty($this->data['images']) && $row['avatar']) $this->data['images'] = array($row['avatar']);
		$this->data['reviews'] = $this->Mcatalog->reviews($row['id']);
		$this->data['summary'] = $this->Mcatalog->review_summary($row['id']);
		$this->data['related'] = $this->Mcatalog->related($row, 10);
		$this->data['parent'] = ((int) $row['category_parent'] > 0) ? $this->Mcatalog->category($row['category_parent']) : NULL;
		$this->data['title'] = $row['name'].' - '.shop_name();
		$this->data['view'] = 'detail';
		$this->load->view('frontend/layout', $this->data);
	}

	// ================= GIỎ HÀNG (AJAX) =================

	protected function cart_json($res)
	{
		$sum = $this->shopcart->summary();
		$items = array();
		foreach ($sum['items'] as $id => $it)
		{
			$items[$id] = array('qty' => $it['qty'], 'line_total' => $it['line_total'], 'not_enough' => $it['not_enough']);
		}
		$free = $sum['free_ship'];
		$out = array_merge($res, array(
			'count'         => $sum['qty'],
			'subtotal'      => $sum['subtotal'],
			'shipping'      => $sum['shipping'],
			'discount'      => $sum['discount'],
			'total'         => $sum['total'],
			'items'         => $items,
			'stock_problem' => $this->shopcart->has_stock_problem(),
			'free_ship_left'    => $free > 0 ? max(0, $free - $sum['subtotal']) : 0,
			'free_ship_percent' => $free > 0 ? min(100, round($sum['subtotal'] * 100 / $free)) : 100,
		));
		$this->output->set_content_type('application/json')->set_output(json_encode($out));
	}

	public function addcart()
	{
		$this->cart_json($this->shopcart->add($this->input->post('id'), $this->input->post('qty') ?: 1));
	}

	public function update()
	{
		$this->cart_json($this->shopcart->update($this->input->post('id'), $this->input->post('sl')));
	}

	public function remove()
	{
		$this->cart_json($this->shopcart->remove($this->input->post('id')));
	}

	// ================= ĐÁNH GIÁ =================

	public function review()
	{
		$id = (int) $this->input->post('product_id');
		$product = $this->db->where('id', $id)->where('trash', 1)->get('db_product')->row_array();
		if ( ! $product) show_404();
		$customer = $this->session->userdata('sessionKhachHang');
		$name = trim((string) ($customer ? $customer['fullname'] : $this->input->post('fullname')));
		$content = trim((string) $this->input->post('content'));
		$rating = max(1, min(5, (int) $this->input->post('rating')));
		if (mb_strlen($name) < 2 || mb_strlen($content) < 5)
		{
			$this->session->set_flashdata('toast', array('type' => 'error', 'message' => 'Vui lòng nhập họ tên và nội dung đánh giá (tối thiểu 5 ký tự).'));
		}
		else
		{
			$this->Mcatalog->add_review(array(
				'product_id'  => $id,
				'customer_id' => $customer ? (int) $customer['id'] : NULL,
				'fullname'    => mb_substr(strip_tags($name), 0, 100),
				'rating'      => $rating,
				'content'     => mb_substr(strip_tags($content), 0, 2000),
				'created_at'  => date('Y-m-d H:i:s'),
				'status'      => 1,
			));
			$this->session->set_flashdata('toast', array('type' => 'success', 'message' => 'Cảm ơn bạn đã đánh giá sản phẩm!'));
		}
		redirect(base_url($product['alias']).'#reviews');
	}
}
