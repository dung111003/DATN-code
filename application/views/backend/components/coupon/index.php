<?php
$CI =& get_instance();
$states = array('' => 'Mọi trạng thái', 'active' => 'Đang hiệu lực', 'scheduled' => 'Chưa bắt đầu', 'expired' => 'Hết hạn', 'used_up' => 'Hết lượt', 'disabled' => 'Tạm tắt');
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Quản lý voucher<small>Giảm theo % (có mức giảm tối đa) hoặc giảm số tiền cố định</small></h1>
		<div class="breadcrumb">
			<?php if ((int) $user['role'] === 1): ?><a class="btn btn-sm btn-primary" href="admin/coupon/insert"><i class="fa fa-plus"></i> Tạo voucher</a><?php endif; ?>
			<a class="btn btn-sm btn-default" href="admin/coupon/recyclebin"><i class="fa fa-trash"></i> Thùng rác (<?php echo (int) $trash_count; ?>)</a>
		</div>
	</section>
	<section class="content">
		<div class="adm-kpis adm-kpis--5">
			<div class="adm-kpi"><div class="adm-kpi__icon ic-slate"><i class="fa fa-ticket"></i></div><div class="adm-kpi__label">Tổng voucher</div><div class="adm-kpi__value"><?php echo (int) $stats['total']; ?></div></div>
			<div class="adm-kpi"><div class="adm-kpi__icon ic-green"><i class="fa fa-check-circle"></i></div><div class="adm-kpi__label">Đang hiệu lực</div><div class="adm-kpi__value"><?php echo (int) $stats['active']; ?></div></div>
			<div class="adm-kpi"><div class="adm-kpi__icon ic-violet"><i class="fa fa-percent"></i></div><div class="adm-kpi__label">Giảm theo % / Số tiền</div><div class="adm-kpi__value"><?php echo (int) $stats['percent']; ?> <small>/ <?php echo (int) $stats['fixed']; ?></small></div></div>
			<div class="adm-kpi"><div class="adm-kpi__icon ic-blue"><i class="fa fa-repeat"></i></div><div class="adm-kpi__label">Lượt đã sử dụng</div><div class="adm-kpi__value"><?php echo number_format($stats['used']); ?></div></div>
			<div class="adm-kpi"><div class="adm-kpi__icon ic-red"><i class="fa fa-gift"></i></div><div class="adm-kpi__label">Tổng tiền đã giảm</div><div class="adm-kpi__value" style="font-size:20px"><?php echo money($stats['saved']); ?></div></div>
		</div>
		<div class="box">
			<form class="adm-toolbar" method="get" action="admin/coupon">
				<div class="adm-search"><i class="fa fa-search"></i><input type="text" class="form-control" name="q" value="<?php echo e($f['q']); ?>" placeholder="Tìm mã hoặc mô tả..."></div>
				<select name="type" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi loại</option>
					<option value="percent" <?php echo $f['type'] === 'percent' ? 'selected' : ''; ?>>Giảm theo %</option>
					<option value="fixed" <?php echo $f['type'] === 'fixed' ? 'selected' : ''; ?>>Giảm số tiền</option>
				</select>
				<select name="state" class="form-control" onchange="this.form.submit()">
					<?php foreach ($states as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $f['state'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?>
				</select>
				<select name="source" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi nguồn</option>
					<option value="admin" <?php echo $f['source'] === 'admin' ? 'selected' : ''; ?>>Do shop tạo</option>
					<option value="auto" <?php echo $f['source'] === 'auto' ? 'selected' : ''; ?>>Tặng thành viên mới</option>
				</select>
				<button class="btn btn-dark" type="submit"><i class="fa fa-filter"></i> Lọc</button>
				<a class="btn btn-soft" href="admin/coupon"><i class="fa fa-refresh"></i></a>
			</form>
			<div class="adm-table-wrap">
				<table class="adm-table">
					<thead><tr><th class="stt">STT</th><th>Mã voucher</th><th>Mức giảm</th><th class="num">Đơn tối thiểu</th><th>Thời gian hiệu lực</th><th>Lượt dùng</th><th>Trạng thái</th><th class="center">Bật/Tắt</th><th class="center">Thao tác</th></tr></thead>
					<tbody>
					<?php if (empty($list)): ?><tr><td colspan="9"><div class="adm-empty"><i class="fa fa-ticket"></i>Không có voucher phù hợp</div></td></tr><?php endif; ?>
					<?php foreach ($list as $i => $v): $state = $CI->Mvoucher->state($v); $lbl = $CI->Mvoucher->state_label($state); $pct = (int) $v['limit_number'] > 0 ? min(100, round($v['number_used'] * 100 / $v['limit_number'])) : 0; ?>
						<tr>
							<td class="stt"><?php echo $offset + $i + 1; ?></td>
							<td class="nowrap">
								<span class="adm-code" style="font-size:14px"><?php echo e($v['code']); ?></span>
								<span class="adm-cell-sub"><?php echo (int) $v['orders'] === 0 ? '<i class="fa fa-user-plus"></i> Quà thành viên mới' : e(mb_strimwidth($v['description'], 0, 42, '…')); ?></span>
							</td>
							<td class="nowrap">
								<?php if ($v['type'] === 'percent'): ?>
									<span class="st-badge st-violet"><i class="fa fa-percent"></i> Giảm <?php echo (int) $v['discount']; ?>%</span>
									<span class="adm-cell-sub"><?php echo (int) $v['max_discount'] > 0 ? 'Tối đa '.money($v['max_discount']) : 'Không giới hạn mức giảm'; ?></span>
								<?php else: ?>
									<span class="st-badge st-info"><i class="fa fa-money"></i> Giảm <?php echo money($v['discount']); ?></span>
									<span class="adm-cell-sub">Số tiền cố định</span>
								<?php endif; ?>
							</td>
							<td class="num"><?php echo (int) $v['payment_limit'] > 0 ? money($v['payment_limit']) : '<span class="text-muted">Mọi đơn</span>'; ?></td>
							<td class="nowrap"><span class="adm-cell-main" style="font-weight:500"><?php echo $v['start_date'] ? vn_date($v['start_date'], 'd/m/Y') : '—'; ?> → <?php echo vn_date($v['expiration_date'], 'd/m/Y'); ?></span>
								<?php $left = (strtotime($v['expiration_date']) - strtotime(date('Y-m-d'))) / 86400; if ($state === 'active'): ?><span class="adm-cell-sub">Còn <?php echo (int) $left; ?> ngày</span><?php endif; ?></td>
							<td style="min-width:130px"><b><?php echo (int) $v['number_used']; ?></b> / <?php echo (int) $v['limit_number'] ?: '∞'; ?><div class="adm-progress" style="margin-top:5px"><i style="width:<?php echo $pct; ?>%;background:<?php echo $pct >= 90 ? '#dc2626' : '#2a78d6'; ?>"></i></div></td>
							<td><span class="st-badge st-<?php echo $lbl[1]; ?>"><?php echo $lbl[0]; ?></span></td>
							<td class="center"><a href="admin/coupon/status/<?php echo (int) $v['id']; ?>" class="adm-switch <?php echo (int) $v['status'] === 1 ? 'on' : ''; ?>" title="Bật / tắt"><span></span></a></td>
							<td class="center"><div class="adm-actions">
								<?php if ((int) $user['role'] === 1): ?><a class="btn adm-icon-btn primary" href="admin/coupon/update/<?php echo (int) $v['id']; ?>" title="Sửa"><i class="fa fa-pencil"></i></a><?php endif; ?>
								<a class="btn adm-icon-btn" href="admin/orders?q=&amp;coupon=1" title="Đơn dùng voucher" onclick="location.href='admin/coupon/update/<?php echo (int) $v['id']; ?>#usage';return false;"><i class="fa fa-list"></i></a>
								<a class="btn adm-icon-btn danger" href="admin/coupon/trash/<?php echo (int) $v['id']; ?>" title="Xóa" onclick="return confirm('Chuyển voucher <?php echo e($v['code']); ?> vào thùng rác?')"><i class="fa fa-trash"></i></a>
							</div></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php $this->load->view('backend/modules/table_foot', array('total' => $total, 'offset' => $offset, 'count' => count($list), 'pagination' => $pagination, 'base' => 'admin/coupon')); ?>
		</div>
	</section>
</div>
