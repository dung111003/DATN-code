<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Coupon extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Mvoucher');
		$this->data['com'] = 'coupon';
	}

	protected function filters($trash = 1)
	{
		return array(
			'q'      => trim((string) $this->input->get('q')),
			'type'   => (string) $this->input->get('type'),
			'state'  => (string) $this->input->get('state'),
			'source' => (string) $this->input->get('source'),
			'trash'  => $trash,
		);
	}

	public function index()
	{
		$f = $this->filters();
		$per = $this->per_page();
		$total = $this->Mvoucher->admin_count($f);
		$page = min($this->page(), max(1, (int) ceil($total / $per)));
		$this->data['f'] = $f;
		$this->data['list'] = $this->Mvoucher->admin_list($f, $per, ($page - 1) * $per);
		$this->data['total'] = $total;
		$this->data['offset'] = ($page - 1) * $per;
		$this->data['pagination'] = paginate($total, $per, $page, 'admin/coupon');
		$this->data['stats'] = $this->Mvoucher->stats();
		$this->data['trash_count'] = $this->db->where('trash', 0)->count_all_results('db_discount');
		$this->render('index', 'Quản lý voucher');
	}

	protected function rules($id = 0)
	{
		$this->form_validation->set_rules('code', 'Mã voucher', 'trim|required|min_length[4]|max_length[30]|alpha_dash|callback_code_unique['.$id.']');
		$this->form_validation->set_rules('type', 'Loại giảm giá', 'required|in_list[fixed,percent]');
		if ($this->input->post('type') === 'percent')
		{
			$this->form_validation->set_rules('discount', 'Phần trăm giảm', 'required|integer|greater_than[0]|less_than_equal_to[100]');
			$this->form_validation->set_rules('max_discount', 'Giảm tối đa', 'integer|greater_than_equal_to[0]');
		}
		else
		{
			$this->form_validation->set_rules('discount', 'Số tiền giảm', 'required|integer|greater_than[0]');
		}
		$this->form_validation->set_rules('payment_limit', 'Đơn tối thiểu', 'integer|greater_than_equal_to[0]');
		$this->form_validation->set_rules('limit_number', 'Số lượt sử dụng', 'required|integer|greater_than_equal_to[0]');
		$this->form_validation->set_rules('expiration_date', 'Ngày hết hạn', 'required|callback_valid_dates');
		$this->form_validation->set_message('required', '{field} không được để trống.');
	}

	protected function payload()
	{
		$type = $this->input->post('type') === 'percent' ? 'percent' : 'fixed';
		return array(
			'code'            => strtoupper(trim($this->input->post('code'))),
			'type'            => $type,
			'discount'        => (int) $this->input->post('discount'),
			'max_discount'    => $type === 'percent' ? (int) $this->input->post('max_discount') : 0,
			'payment_limit'   => (int) $this->input->post('payment_limit'),
			'limit_number'    => (int) $this->input->post('limit_number'),
			'start_date'      => $this->input->post('start_date') ?: NULL,
			'expiration_date' => $this->input->post('expiration_date'),
			'description'     => (string) $this->input->post('description', TRUE),
			'status'          => $this->input->post('status') ? 1 : 0,
		);
	}

	public function insert()
	{
		$this->require_admin();
		$this->rules();
		if ($this->form_validation->run() === TRUE)
		{
			$data = $this->payload() + array('number_used' => 0, 'created' => date('Y-m-d'), 'orders' => 1, 'trash' => 1);
			$this->Mvoucher->insert($data);
			$this->session->set_flashdata('success', 'Đã tạo voucher '.$data['code']);
			redirect('admin/coupon');
		}
		$this->data['row'] = NULL;
		$this->render('form', 'Tạo voucher mới');
	}

	public function update($id = 0)
	{
		$this->require_admin();
		$row = $this->Mvoucher->find($id);
		if ( ! $row) show_404();
		$this->rules($id);
		if ($this->form_validation->run() === TRUE)
		{
			$this->Mvoucher->update($id, $this->payload());
			$this->session->set_flashdata('success', 'Đã cập nhật voucher '.strtoupper($this->input->post('code')));
			redirect('admin/coupon');
		}
		$this->data['row'] = $row;
		$this->data['usage'] = $this->Mvoucher->usage_orders($id, 8);
		$this->render('form', 'Cập nhật voucher '.$row['code']);
	}

	public function code_unique($code, $id)
	{
		if ($this->Mvoucher->code_exists(strtoupper($code), (int) $id))
		{
			$this->form_validation->set_message('code_unique', 'Mã voucher đã tồn tại.');
			return FALSE;
		}
		return TRUE;
	}

	public function valid_dates($end)
	{
		$start = $this->input->post('start_date');
		if ($start && $end && $start > $end)
		{
			$this->form_validation->set_message('valid_dates', 'Ngày hết hạn phải sau ngày bắt đầu.');
			return FALSE;
		}
		return TRUE;
	}

	public function status($id = 0)
	{
		$row = $this->Mvoucher->find($id);
		if ($row)
		{
			$this->Mvoucher->update($id, array('status' => (int) $row['status'] === 1 ? 0 : 1));
			$this->session->set_flashdata('success', ((int) $row['status'] === 1 ? 'Đã tắt' : 'Đã bật').' voucher '.$row['code']);
		}
		redirect($this->input->server('HTTP_REFERER') ?: 'admin/coupon');
	}

	public function trash($id = 0)
	{
		$this->Mvoucher->update($id, array('trash' => 0));
		$this->session->set_flashdata('success', 'Đã chuyển voucher vào thùng rác');
		redirect('admin/coupon');
	}

	public function recyclebin()
	{
		$f = $this->filters(0);
		$per = $this->per_page();
		$total = $this->Mvoucher->admin_count($f);
		$page = min($this->page(), max(1, (int) ceil($total / $per)));
		$this->data['f'] = $f;
		$this->data['list'] = $this->Mvoucher->admin_list($f, $per, ($page - 1) * $per);
		$this->data['total'] = $total;
		$this->data['offset'] = ($page - 1) * $per;
		$this->data['pagination'] = paginate($total, $per, $page, 'admin/coupon/recyclebin');
		$this->render('recyclebin', 'Thùng rác voucher');
	}

	public function restore($id = 0)
	{
		$this->Mvoucher->update($id, array('trash' => 1));
		$this->session->set_flashdata('success', 'Đã khôi phục voucher');
		redirect('admin/coupon/recyclebin');
	}

	public function delete($id = 0)
	{
		$this->require_admin();
		$this->Mvoucher->delete($id);
		$this->session->set_flashdata('success', 'Đã xóa vĩnh viễn voucher');
		redirect('admin/coupon/recyclebin');
	}
}
