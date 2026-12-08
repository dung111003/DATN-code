<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Tintuc extends CI_Controller {

	const PER_PAGE = 9;

	function __construct()
	{
		parent::__construct();
		$this->load->model('frontend/Mcontent');
		$this->load->model('Mcatalog');
		$this->data['com'] = 'tintuc';
	}

	public function index()
	{
		$page = max(1, (int) $this->input->get('page'));
		$total = $this->Mcontent->content_count();
		$this->data['list'] = $this->Mcontent->content_list_home(self::PER_PAGE, ($page - 1) * self::PER_PAGE);
		$this->data['pagination'] = paginate($total, self::PER_PAGE, $page, 'tin-tuc');
		$this->data['title'] = 'Tin tức công nghệ - '.shop_name();
		$this->data['view'] = 'index';
		$this->load->view('frontend/layout', $this->data);
	}

	public function detail()
	{
		$aurl = explode('/', uri_string());
		$row = $this->Mcontent->content_get_detail(isset($aurl[1]) ? $aurl[1] : '');
		if ( ! $row) show_404();
		$this->data['row'] = $row;
		$this->data['latest'] = $this->Mcontent->content_get_news(6);
		$f = $this->Mcatalog->parse_filters(array('sort' => 'bestseller'));
		$this->data['hot'] = $this->Mcatalog->products($f, 5);
		$this->data['title'] = $row['title'];
		$this->data['view'] = 'detail';
		$this->load->view('frontend/layout', $this->data);
	}
}
