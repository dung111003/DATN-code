<?php
$CI =& get_instance();
$tabs = array(
	''          => array('Tất cả', 'all'),
	'await_pay' => array('Chờ thanh toán (online)', 'await_pay'),
	'0'         => array('Chờ xác nhận', '0'),
	'1'         => array('Đang giao', '1'),
	'2'         => array('Hoàn tất', '2'),
	'cancelled' => array('Đã hủy', 'cancelled'),
	'refund'    => array('Chờ hoàn tiền', 'refund'),
);
$cur = $f['status'];
$back = 'admin/orders'.($_SERVER['QUERY_STRING'] ? '?'.$_SERVER['QUERY_STRING'] : '');
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Quản lý đơn hàng<small><?php echo number_format($total); ?> đơn · Tổng giá trị <?php echo money($sum); ?></small></h1>
		<div class="breadcrumb">
			<a class="btn btn-sm adm-btn-excel" href="<?php echo e(query_url('admin/orders/export', array('page' => NULL))); ?>"><i class="fa fa-file-excel-o"></i> Xuất Excel</a>
			<a class="btn btn-sm btn-default" href="admin/orders/recyclebin"><i class="fa fa-archive"></i> Lưu trữ (<?php echo (int) $trash_count; ?>)</a>
		</div>
	</section>
	<section class="content">
		<div class="box">
			<div class="adm-tabs">
				<?php foreach ($tabs as $k => $t): ?>
					<a class="<?php echo (string) $cur === (string) $k ? 'active' : ''; ?>" href="<?php echo e(query_url('admin/orders', array('status' => $k === '' ? NULL : $k, 'page' => NULL))); ?>"><?php echo $t[0]; ?><em><?php echo number_format($counts[$t[1]]); ?></em></a>
				<?php endforeach; ?>
			</div>
			<form class="adm-toolbar" method="get" action="admin/orders">
				<?php if ($cur !== ''): ?><input type="hidden" name="status" value="<?php echo e($cur); ?>"><?php endif; ?>
				<div class="adm-search"><i class="fa fa-search"></i><input type="text" class="form-control" name="q" value="<?php echo e($f['q']); ?>" placeholder="Mã đơn, tên, SĐT, email..."></div>
				<select name="payment_type" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi hình thức TT</option>
					<option value="2" <?php echo $f['payment_type'] === 2 ? 'selected' : ''; ?>>Ship COD</option>
					<option value="1" <?php echo $f['payment_type'] === 1 ? 'selected' : ''; ?>>Thanh toán online</option>
				</select>
				<select name="payment_status" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi trạng thái TT</option>
					<?php foreach (payment_status_list() as $k => $p): ?><option value="<?php echo $k; ?>" <?php echo $f['payment_status'] === (string) $k ? 'selected' : ''; ?>><?php echo $p['label']; ?></option><?php endforeach; ?>
				</select>
				<select name="province" class="form-control" style="max-width:170px" onchange="this.form.submit()">
					<option value="">Mọi tỉnh / thành</option>
					<?php foreach ($provinces as $p): ?><option value="<?php echo (int) $p['id']; ?>" <?php echo $f['province'] == $p['id'] ? 'selected' : ''; ?>><?php echo e($p['name']); ?></option><?php endforeach; ?>
				</select>
				<input type="date" name="from" class="form-control" value="<?php echo e($f['from']); ?>" title="Từ ngày">
				<input type="date" name="to" class="form-control" value="<?php echo e($f['to']); ?>" title="Đến ngày">
				<label style="font-weight:500 !important;margin:0 4px"><input type="checkbox" name="coupon" value="1" <?php echo $f['coupon'] ? 'checked' : ''; ?> onchange="this.form.submit()"> Có voucher</label>
				<select name="sort" class="form-control" onchange="this.form.submit()">
					<option value="">Mới nhất</option>
					<option value="oldest" <?php echo $f['sort'] === 'oldest' ? 'selected' : ''; ?>>Cũ nhất</option>
					<option value="money_desc" <?php echo $f['sort'] === 'money_desc' ? 'selected' : ''; ?>>Giá trị cao nhất</option>
					<option value="money_asc" <?php echo $f['sort'] === 'money_asc' ? 'selected' : ''; ?>>Giá trị thấp nhất</option>
				</select>
				<button class="btn btn-dark" type="submit"><i class="fa fa-filter"></i> Lọc</button>
				<a class="btn btn-soft" href="admin/orders"><i class="fa fa-refresh"></i></a>
			</form>
			<div class="adm-table-wrap">
				<table class="adm-table">
					<thead>
						<tr>
							<th class="stt">STT</th>
							<th>Mã đơn hàng</th>
							<th>Khách hàng</th>
							<th class="center">SL</th>
							<th>Thanh toán</th>
							<th>Trạng thái</th>
							<th class="num">Tổng tiền</th>
							<th class="center">Xử lý</th>
							<th class="center" style="width:110px">Thao tác</th>
						</tr>
					</thead>
					<tbody>
					<?php if (empty($list)): ?>
						<tr><td colspan="9"><div class="adm-empty"><i class="fa fa-inbox"></i>Không có đơn hàng phù hợp bộ lọc</div></td></tr>
					<?php endif; ?>
					<?php foreach ($list as $i => $o): $acts = $CI->order_service->admin_actions($o); ?>
						<tr>
							<td class="stt"><?php echo $offset + $i + 1; ?></td>
							<td class="nowrap">
								<a class="adm-code" href="admin/orders/detail/<?php echo (int) $o['id']; ?>">#<?php echo e($o['orderCode']); ?></a>
								<span class="adm-cell-sub"><i class="fa fa-clock-o"></i> <?php echo vn_date($o['orderdate']); ?></span>
							</td>
							<td class="nowrap">
								<span class="adm-cell-main"><?php echo e($o['fullname']); ?></span>
								<span class="adm-cell-sub"><i class="fa fa-phone"></i> <?php echo e($o['phone']); ?> · <?php echo e(short_place($o['province_name'])); ?></span>
							</td>
							<td class="center"><?php echo (int) $o['total_qty']; ?></td>
							<td class="nowrap"><?php echo payment_method_badge($o['payment_type']); ?><br><span style="display:inline-block;margin-top:4px"><?php echo payment_status_badge($o['payment_status']); ?></span></td>
							<td class="nowrap"><?php echo order_stage_badge($o); ?></td>
							<td class="num nowrap">
								<span class="adm-money adm-money--red"><?php echo money($o['money']); ?></span>
								<?php if ((int) $o['coupon'] > 0): ?><span class="adm-cell-sub"><i class="fa fa-ticket"></i> <?php echo e($o['coupon_code']); ?> −<?php echo short_money($o['coupon']); ?></span><?php endif; ?>
							</td>
							<td class="center">
								<?php $main = NULL; foreach ($acts as $a) { if ($a['status'] !== 4) { $main = $a; break; } } ?>
								<?php if ($main): ?>
									<form method="post" action="admin/orders/update_status/<?php echo (int) $o['id']; ?>" style="display:inline" onsubmit="return confirm(<?php echo e(json_encode($main['confirm'])); ?>)">
										<input type="hidden" name="status" value="<?php echo e($main['status']); ?>"><input type="hidden" name="back" value="<?php echo e($back); ?>">
										<button class="btn btn-xs <?php echo $main['class']; ?>" type="submit"><i class="fa <?php echo $main['icon']; ?>"></i> <?php echo $main['label']; ?></button>
									</form>
								<?php elseif ((int) $o['status'] === 0): ?>
									<span class="adm-cell-sub" style="margin:0"><i class="fa fa-hourglass-half"></i> Đợi khách thanh toán</span>
								<?php else: ?>
									<span class="adm-cell-sub" style="margin:0">—</span>
								<?php endif; ?>
							</td>
							<td class="center">
								<div class="adm-actions">
									<a class="btn adm-icon-btn primary" href="admin/orders/detail/<?php echo (int) $o['id']; ?>" title="Xem chi tiết"><i class="fa fa-eye"></i></a>
									<a class="btn adm-icon-btn" href="admin/orders/invoice/<?php echo (int) $o['id']; ?>" target="_blank" title="In hóa đơn"><i class="fa fa-print"></i></a>
									<?php if (in_array((int) $o['status'], array(2, 3, 4))): ?>
										<a class="btn adm-icon-btn danger" href="admin/orders/trash/<?php echo (int) $o['id']; ?>" title="Lưu trữ" onclick="return confirm('Chuyển đơn hàng vào lưu trữ?')"><i class="fa fa-archive"></i></a>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php $this->load->view('backend/modules/table_foot', array('total' => $total, 'offset' => $offset, 'count' => count($list), 'pagination' => $pagination, 'base' => 'admin/orders')); ?>
		</div>
	</section>
</div>
