<?php
$r = $row ?: array('code' => '', 'type' => 'percent', 'discount' => '', 'max_discount' => '', 'payment_limit' => 0, 'limit_number' => 100, 'start_date' => date('Y-m-d'), 'expiration_date' => date('Y-m-d', strtotime('+30 days')), 'description' => '', 'status' => 1, 'number_used' => 0);
$v = function ($k) use ($r) { return set_value($k, $r[$k]); };
$type = $v('type');
$action = $row ? 'admin/coupon/update/'.(int) $row['id'] : 'admin/coupon/insert';
?>
<div class="content-wrapper">
	<form method="post" action="<?php echo $action; ?>" id="voucher-form">
	<section class="content-header">
		<h1><?php echo $row ? 'Cập nhật voucher <span class="adm-code">'.e($row['code']).'</span>' : 'Tạo voucher mới'; ?><small>Thiết lập mức giảm, điều kiện áp dụng và thời gian hiệu lực</small></h1>
		<div class="breadcrumb">
			<a class="btn btn-sm btn-default" href="admin/coupon"><i class="fa fa-arrow-left"></i> Quay lại</a>
			<button class="btn btn-sm btn-primary" type="submit"><i class="fa fa-save"></i> Lưu voucher</button>
		</div>
	</section>
	<section class="content">
		<?php if (validation_errors()): ?><div class="alert alert-danger" style="border-radius:12px"><?php echo validation_errors(); ?></div><?php endif; ?>
		<div class="adm-grid adm-grid--2-1">
			<div>
				<div class="adm-form-card">
					<h4><i class="fa fa-sliders"></i> Loại giảm giá</h4>
					<div class="adm-typecards">
						<label class="adm-typecard"><input type="radio" name="type" value="percent" <?php echo $type === 'percent' ? 'checked' : ''; ?>><div><i class="fa fa-percent"></i><strong>Giảm theo phần trăm</strong><small>Giảm X% giá trị tiền hàng, có thể giới hạn số tiền giảm tối đa.</small></div></label>
						<label class="adm-typecard"><input type="radio" name="type" value="fixed" <?php echo $type === 'fixed' ? 'checked' : ''; ?>><div><i class="fa fa-money"></i><strong>Giảm số tiền cố định</strong><small>Giảm thẳng một số tiền cụ thể cho đơn hàng.</small></div></label>
					</div>
					<div class="row">
						<div class="col-sm-6 form-group">
							<label>Mã voucher *</label>
							<input type="text" name="code" class="form-control" value="<?php echo e($v('code')); ?>" placeholder="VD: SALE10" style="text-transform:uppercase;font-weight:700;letter-spacing:1px" maxlength="30">
							<?php echo form_error('code', '<div class="error">', '</div>'); ?>
						</div>
						<div class="col-sm-6 form-group">
							<label data-label-discount>Mức giảm *</label>
							<div class="input-group">
								<input type="number" name="discount" class="form-control" value="<?php echo e($v('discount')); ?>" min="1">
								<span class="input-group-addon" data-unit><?php echo $type === 'percent' ? '%' : '₫'; ?></span>
							</div>
							<?php echo form_error('discount', '<div class="error">', '</div>'); ?>
						</div>
						<div class="col-sm-6 form-group" data-only-percent>
							<label>Giảm tối đa</label>
							<div class="input-group"><input type="number" name="max_discount" class="form-control" value="<?php echo e($v('max_discount')); ?>" min="0" step="1000" placeholder="0 = không giới hạn"><span class="input-group-addon">₫</span></div>
							<?php echo form_error('max_discount', '<div class="error">', '</div>'); ?>
						</div>
						<div class="col-sm-6 form-group">
							<label>Giá trị đơn hàng tối thiểu</label>
							<div class="input-group"><input type="number" name="payment_limit" class="form-control" value="<?php echo e($v('payment_limit')); ?>" min="0" step="1000"><span class="input-group-addon">₫</span></div>
							<?php echo form_error('payment_limit', '<div class="error">', '</div>'); ?>
						</div>
					</div>
				</div>
				<div class="adm-form-card">
					<h4><i class="fa fa-calendar"></i> Điều kiện & thời gian</h4>
					<div class="row">
						<div class="col-sm-4 form-group"><label>Số lượt sử dụng *</label><input type="number" name="limit_number" class="form-control" value="<?php echo e($v('limit_number')); ?>" min="0"><small class="text-muted">0 = không giới hạn</small><?php echo form_error('limit_number', '<div class="error">', '</div>'); ?></div>
						<div class="col-sm-4 form-group"><label>Ngày bắt đầu</label><input type="date" name="start_date" class="form-control" value="<?php echo e($v('start_date')); ?>"></div>
						<div class="col-sm-4 form-group"><label>Ngày hết hạn *</label><input type="date" name="expiration_date" class="form-control" value="<?php echo e($v('expiration_date')); ?>"><?php echo form_error('expiration_date', '<div class="error">', '</div>'); ?></div>
						<div class="col-sm-12 form-group"><label>Mô tả</label><textarea name="description" class="form-control" rows="2" placeholder="Mô tả ngắn hiển thị cho khách"><?php echo e($v('description')); ?></textarea></div>
						<div class="col-sm-12"><label style="font-weight:600"><input type="checkbox" name="status" value="1" <?php echo $v('status') ? 'checked' : ''; ?>> Kích hoạt voucher (khách có thể sử dụng)</label></div>
					</div>
				</div>
				<?php if ( ! empty($usage)): ?>
				<div class="adm-form-card" id="usage" style="padding:0">
					<h4 style="padding:18px 18px 10px;margin:0">Đơn hàng đã dùng voucher này</h4>
					<table class="adm-table"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày</th><th class="num">Giảm</th><th class="num">Tổng đơn</th></tr></thead><tbody>
					<?php foreach ($usage as $o): ?><tr><td><a class="adm-code" href="admin/orders/detail/<?php echo (int) $o['id']; ?>">#<?php echo e($o['orderCode']); ?></a></td><td><?php echo e($o['fullname']); ?></td><td><?php echo vn_date($o['orderdate']); ?></td><td class="num" style="color:#16a34a">−<?php echo money($o['coupon']); ?></td><td class="num adm-money"><?php echo money($o['money']); ?></td></tr><?php endforeach; ?>
					</tbody></table>
				</div>
				<?php endif; ?>
			</div>
			<div>
				<div class="adm-form-card" style="position:sticky;top:70px">
					<h4><i class="fa fa-eye"></i> Xem trước</h4>
					<div class="adm-voucher-preview">
						<div class="sub">MÃ GIẢM GIÁ</div>
						<div class="code" data-pv-code>CODE</div>
						<div class="val" data-pv-val>—</div>
						<div class="sub" data-pv-cond></div>
					</div>
					<h4 style="margin-top:18px"><i class="fa fa-calculator"></i> Thử tính giảm giá</h4>
					<div class="form-group"><label>Giá trị đơn hàng thử</label><div class="input-group"><input type="number" class="form-control" id="pv-sample" value="15000000" step="100000"><span class="input-group-addon">₫</span></div></div>
					<div style="background:#f8fafc;border-radius:12px;padding:12px 14px;font-size:13px">
						<div style="display:flex;justify-content:space-between"><span>Số tiền được giảm</span><b data-pv-amount style="color:#16a34a">0₫</b></div>
						<div style="display:flex;justify-content:space-between;margin-top:6px"><span>Khách thanh toán</span><b data-pv-pay>0₫</b></div>
						<div data-pv-note class="text-muted" style="margin-top:6px;font-size:12px"></div>
					</div>
					<?php if ($row): ?><p class="text-muted" style="margin:14px 0 0;font-size:12.5px"><i class="fa fa-info-circle"></i> Đã dùng <b><?php echo (int) $row['number_used']; ?></b> lượt.</p><?php endif; ?>
				</div>
			</div>
		</div>
	</section>
	</form>
</div>
<script>
$(function () {
	var vnd = function (n) { return new Intl.NumberFormat('vi-VN').format(Math.round(n || 0)) + '₫'; };
	function sync() {
		var f = $('#voucher-form'), type = f.find('[name=type]:checked').val();
		var d = +f.find('[name=discount]').val() || 0, max = +f.find('[name=max_discount]').val() || 0, min = +f.find('[name=payment_limit]').val() || 0;
		$('[data-only-percent]').toggle(type === 'percent');
		$('[data-unit]').text(type === 'percent' ? '%' : '₫');
		$('[data-label-discount]').text(type === 'percent' ? 'Phần trăm giảm *' : 'Số tiền giảm *');
		$('[data-pv-code]').text((f.find('[name=code]').val() || 'CODE').toUpperCase());
		$('[data-pv-val]').text(type === 'percent' ? 'Giảm ' + d + '%' + (max ? ' (tối đa ' + vnd(max) + ')' : '') : 'Giảm ' + vnd(d));
		var exp = f.find('[name=expiration_date]').val();
		$('[data-pv-cond]').text((min ? 'Đơn từ ' + vnd(min) : 'Áp dụng mọi đơn') + (exp ? ' · HSD ' + exp.split('-').reverse().join('/') : ''));
		var s = +$('#pv-sample').val() || 0, amt = 0, note = '';
		if (s < min) { note = 'Đơn chưa đạt giá trị tối thiểu, chưa được áp dụng.'; }
		else { amt = type === 'percent' ? Math.floor(s * d / 100) : d; if (type === 'percent' && max && amt > max) { amt = max; note = 'Đã chạm mức giảm tối đa.'; } amt = Math.min(amt, s); }
		$('[data-pv-amount]').text('−' + vnd(amt)); $('[data-pv-pay]').text(vnd(s - amt)); $('[data-pv-note]').text(note);
	}
	$('#voucher-form').on('input change', 'input,textarea', sync); $('#pv-sample').on('input', sync); sync();
});
</script>
