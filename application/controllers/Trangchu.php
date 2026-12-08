<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Trangchu extends CI_Controller {

	function __construct()
	{
		parent::__construct();
		$this->load->model('Mcatalog');
		$this->load->model('frontend/Mslider');
		$this->load->model('frontend/Mcontent');
		$this->data['com'] = 'trangchu';
	}

	public function index()
	{
		$base = $this->Mcatalog->parse_filters(array());
		$this->data['banners'] = $this->Mslider->list_img_banner();
		$this->data['tree'] = $this->Mcatalog->category_tree();
		$this->data['flash'] = $this->Mcatalog->products(array_merge($base, array('sale' => 1, 'instock' => 1, 'sort' => 'discount')), 12);
		$this->data['bestseller'] = $this->Mcatalog->products(array_merge($base, array('sort' => 'bestseller')), 12);
		$this->data['newest'] = $this->Mcatalog->products(array_merge($base, array('sort' => 'newest')), 10);
		$sections = array();
		foreach ($this->data['tree'] as $cat)
		{
			$f = array_merge($base, array('cat_ids' => $this->Mcatalog->category_ids_with_children($cat['id']), 'sort' => 'bestseller'));
			$list = $this->Mcatalog->products($f, 10);
			if (count($list) >= 4) $sections[] = array('cat' => $cat, 'list' => $list);
		}
		$this->data['sections'] = $sections;
		$this->data['news'] = $this->Mcontent->content_list_home(4, 0);
		$this->load->model('Mvoucher');
		$this->data['vouchers'] = $this->Mvoucher->public_active(4);
		$this->data['title'] = shop_name().' - Điện thoại, Laptop, Tablet chính hãng giá tốt';
		$this->data['view'] = 'index';
		$this->load->view('frontend/layout', $this->data);
	}
}
