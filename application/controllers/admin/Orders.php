<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Orders extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Mshoporder');
		$this->load->library('Order_service');
		$this->data['com'] = 'orders';
	}

	protected function filters()
	{
		$g = $this->input->get();
		return array(
			'q'              => isset($g['q']) ? trim($g['q']) : '',
			'status'         => isset($g['status']) ? (string) $g['status'] : '',
			'payment_type'   => isset($g['payment_type']) ? (int) $g['payment_type'] : 0,
			'payment_status' => isset($g['payment_status']) ? (string) $g['payment_status'] : '',
			'from'           => isset($g['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $g['from']) ? $g['from'] : '',
			'to'             => isset($g['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $g['to']) ? $g['to'] : '',
			'province'       => isset($g['province']) ? (int) $g['province'] : 0,
			'coupon'         => ! empty($g['coupon']),
			'sort'           => isset($g['sort']) ? $g['sort'] : '',
			'trash'          => 1,
		);
	}

	public function index()
	{
		$f = $this->filters();
		$per = $this->per_page();
		$total = $this->Mshoporder->admin_count($f);
		$page = min($this->page(), max(1, (int) ceil($total / $per)));
		$this->data['f'] = $f;
		$this->data['list'] = $this->Mshoporder->admin_list($f, $per, ($page - 1) * $per);
		$this->data['total'] = $total;
		$this->data['sum'] = $this->Mshoporder->admin_sum($f);
		$this->data['offset'] = ($page - 1) * $per;
		$this->data['counts'] = $this->Mshoporder->status_counts($f);
		$this->data['pagination'] = paginate($total, $per, $page, 'admin/orders');
		$this->data['provinces'] = $this->db->order_by('name')->get('db_province')->result_array();
		$this->data['trash_count'] = $this->db->where('trash', 0)->count_all_results('db_order');
		$this->render('index', 'Quản lý đơn hàng');
	}

	public function detail($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order) show_404();
		$this->data['order'] = $order;
		$this->data['items'] = $this->Mshoporder->items($id);
		$this->data['address'] = $this->Mshoporder->address_text($order);
		$this->data['payments'] = $this->Mshoporder->payments($id);
		$this->data['actions'] = $this->order_service->admin_actions($order);
		$this->data['customer'] = $this->db->where('id', $order['customerid'])->get('db_customer')->row_array();
		$this->data['customer_stats'] = $this->Mshoporder->customer_stats($order['customerid']);
		$this->render('detail', 'Đơn hàng #'.$order['orderCode']);
	}

	/** Giữ link cũ */
	public function view($id = 0)
	{
		redirect('admin/orders/detail/'.(int) $id);
	}

	/** Cập nhật trạng thái theo luồng hợp lệ (POST: status = 1|2|4|refund) */
	public function update_status($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order) show_404();
		$new = $this->input->post('status');
		if ($new === 'refund')
		{
			$ok = $this->order_service->mark_refunded($order);
			$msg = 'Đã xác nhận hoàn tiền cho đơn #'.$order['orderCode'];
		}
		else
		{
			$ok = $this->order_service->change_status($order, (int) $new, 'admin');
			$msg = 'Đơn #'.$order['orderCode'].' → '.order_status((int) $new).'. Đã gửi email thông báo cho khách.';
		}
		$this->session->set_flashdata($ok ? 'success' : 'error', $ok ? $msg : $this->order_service->error);
		$back = $this->input->post('back');
		redirect($back && strpos($back, 'admin/orders') === 0 ? $back : 'admin/orders/detail/'.(int) $id);
	}

	/** Tương thích nút cũ: tiến 1 bước trạng thái */
	public function status($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order) show_404();
		$next = (int) $order['status'] === 0 ? 1 : 2;
		$ok = $this->order_service->change_status($order, $next, 'admin');
		$this->session->set_flashdata($ok ? 'success' : 'error', $ok ? 'Cập nhật đơn #'.$order['orderCode'].' thành công' : $this->order_service->error);
		redirect('admin/orders');
	}

	public function cancelorder($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order) show_404();
		$ok = $this->order_service->change_status($order, 4, 'admin');
		$this->session->set_flashdata($ok ? 'success' : 'error', $ok ? 'Đã hủy đơn #'.$order['orderCode'] : $this->order_service->error);
		redirect('admin/orders');
	}

	public function resend_email($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order) show_404();
		$ok = $this->order_service->send_mail($order, 'resend');
		$this->session->set_flashdata($ok ? 'success' : 'error', $ok ? 'Đã gửi lại email đơn hàng tới '.$order['email'] : 'Gửi email thất bại: '.$this->mailer->last_error);
		redirect('admin/orders/detail/'.(int) $id);
	}

	/** Hóa đơn bán hàng (in / lưu PDF) */
	public function invoice($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order) show_404();
		$this->load->view('backend/components/orders/invoice', array(
			'order'    => $order,
			'items'    => $this->Mshoporder->items($id),
			'address'  => $this->Mshoporder->address_text($order),
			'payments' => $this->Mshoporder->payments($id),
			'user'     => $this->user,
		));
	}

	/** Xuất danh sách đơn hàng (theo bộ lọc hiện tại) ra Excel */
	public function export()
	{
		$f = $this->filters();
		$list = $this->Mshoporder->admin_list($f, 0);
		$this->load->library('Report_excel');
		$this->report_excel->orders_workbook($list, $f, $this->user)->download('don-hang-'.date('Ymd-His').'.xlsx');
	}

	// ---------- Lưu trữ ----------

	public function trash($id = 0)
	{
		$order = $this->Mshoporder->find($id);
		if ( ! $order) show_404();
		if (in_array((int) $order['status'], array(0, 1)) && ! ((int) $order['payment_type'] === 1 && (int) $order['payment_status'] !== 1))
		{
			$this->session->set_flashdata('error', 'Đơn #'.$order['orderCode'].' đang xử lý, chỉ lưu trữ được đơn đã hoàn tất / đã hủy.');
		}
		else
		{
			$this->Mshoporder->update($id, array('trash' => 0));
			$this->session->set_flashdata('success', 'Đã chuyển đơn #'.$order['orderCode'].' vào lưu trữ');
		}
		redirect('admin/orders');
	}

	public function recyclebin()
	{
		$f = $this->filters();
		$f['trash'] = 0;
		$per = $this->per_page();
		$total = $this->Mshoporder->admin_count($f);
		$page = min($this->page(), max(1, (int) ceil($total / $per)));
		$this->data['f'] = $f;
		$this->data['list'] = $this->Mshoporder->admin_list($f, $per, ($page - 1) * $per);
		$this->data['total'] = $total;
		$this->data['offset'] = ($page - 1) * $per;
		$this->data['pagination'] = paginate($total, $per, $page, 'admin/orders/recyclebin');
		$this->render('recyclebin', 'Đơn hàng đã lưu trữ');
	}

	public function restore($id = 0)
	{
		$this->Mshoporder->update($id, array('trash' => 1));
		$this->session->set_flashdata('success', 'Đã khôi phục đơn hàng');
		redirect('admin/orders/recyclebin');
	}

	public function delete($id = 0)
	{
		$this->require_admin();
		$order = $this->Mshoporder->find($id);
		if ($order && (int) $order['trash'] === 0)
		{
			$this->db->where('order_id', $id)->delete('db_payment');
			$this->db->where('orderid', $id)->delete('db_orderdetail');
			$this->db->where('id', $id)->delete('db_order');
			$this->session->set_flashdata('success', 'Đã xóa vĩnh viễn đơn #'.$order['orderCode']);
		}
		redirect('admin/orders/recyclebin');
	}
}
