<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Mreport');
		$this->data['com'] = 'dashboard';
	}

	public function index()
	{
		$r = $this->Mreport->resolve_range($this->input->get('range') ?: '30d', $this->input->get('from'), $this->input->get('to'));
		$this->data['r'] = $r;
		$this->data['k'] = $this->Mreport->kpis($r['from'], $r['to']);
		$this->data['kp'] = $this->Mreport->kpis($r['prev_from'], $r['prev_to']);
		$this->data['series'] = $this->Mreport->series($r['from'], $r['to'], $r['group']);
		$this->data['prev_series'] = $this->Mreport->series($r['prev_from'], $r['prev_to'], $r['group']);
		$this->data['status'] = $this->Mreport->status_breakdown($r['from'], $r['to']);
		$this->data['payments'] = $this->Mreport->payment_breakdown($r['from'], $r['to']);
		$this->data['top_products'] = $this->Mreport->top_products($r['from'], $r['to'], 8);
		$this->data['categories'] = $this->Mreport->category_revenue($r['from'], $r['to']);
		$this->data['top_customers'] = $this->Mreport->top_customers($r['from'], $r['to'], 6);
		$this->data['provinces'] = $this->Mreport->province_revenue($r['from'], $r['to'], 7);
		$this->data['heatmap'] = $this->Mreport->heatmap($r['from'], $r['to']);
		$this->data['low_stock'] = $this->Mreport->low_stock(7);
		$this->data['recent'] = $this->Mreport->recent_orders(8);
		$this->data['totals'] = $this->Mreport->totals();
		$this->data['vouchers'] = $this->Mreport->voucher_usage($r['from'], $r['to'], 5);
		$this->render('index', 'Dashboard');
	}
}
