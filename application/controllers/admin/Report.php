<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Report extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Mreport');
		$this->data['com'] = 'report';
	}

	protected function collect($with_orders = FALSE)
	{
		$r = $this->Mreport->resolve_range($this->input->get('range') ?: 'this_month', $this->input->get('from'), $this->input->get('to'));
		if ($this->input->get('group') === 'day' || $this->input->get('group') === 'month') $r['group'] = $this->input->get('group');
		$d = array(
			'r'             => $r,
			'k'             => $this->Mreport->kpis($r['from'], $r['to']),
			'kp'            => $this->Mreport->kpis($r['prev_from'], $r['prev_to']),
			'series'        => $this->Mreport->series($r['from'], $r['to'], $r['group']),
			'status'        => $this->Mreport->status_breakdown($r['from'], $r['to']),
			'top_products'  => $this->Mreport->top_products($r['from'], $r['to'], 20),
			'categories'    => $this->Mreport->category_revenue($r['from'], $r['to']),
			'top_customers' => $this->Mreport->top_customers($r['from'], $r['to'], 15),
			'provinces'     => $this->Mreport->province_revenue($r['from'], $r['to'], 15),
			'vouchers'      => $this->Mreport->voucher_usage($r['from'], $r['to'], 15),
		);
		if ($with_orders) $d['orders'] = $this->Mreport->orders_in_range($r['from'], $r['to']);
		return $d;
	}

	public function index()
	{
		$this->data = array_merge($this->data, $this->collect());
		$this->render('index', 'Báo cáo thống kê');
	}

	/** Xuất Excel đầy đủ (6 sheet) */
	public function excel()
	{
		$d = $this->collect(TRUE);
		$this->load->library('Report_excel');
		$name = 'bao-cao-kinh-doanh_'.date('dmY', strtotime($d['r']['from'])).'-'.date('dmY', strtotime($d['r']['to'])).'.xlsx';
		$this->report_excel->report_workbook($d, $this->user)->download($name);
	}

	/** Bản in / lưu PDF */
	public function printable()
	{
		$d = $this->collect();
		$d['user'] = $this->user;
		$this->load->view('backend/components/report/print', $d);
	}
}
