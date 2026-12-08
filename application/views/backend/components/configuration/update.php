<?php
$mailOk = env('MAIL_USERNAME') && env('MAIL_PASSWORD');
$vnpOk = env('VNPAY_TMN_CODE') && env('VNPAY_HASH_SECRET');
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Cấu hình hệ thống<small>Phí vận chuyển, thông tin cửa hàng và kết nối dịch vụ</small></h1>
	</section>
	<section class="content">
		<div class="adm-grid adm-grid--2-1">
			<form method="post" action="admin/configuration/update">
				<div class="adm-form-card">
					<h4><i class="fa fa-truck"></i> Vận chuyển</h4>
					<div class="row">
						<div class="col-sm-6 form-group"><label>Phí vận chuyển mặc định</label><div class="input-group"><input type="number" name="priceShip" class="form-control" step="1000" value="<?php echo e(set_value('priceShip', $row['priceShip'])); ?>"><span class="input-group-addon">₫</span></div><?php echo form_error('priceShip', '<div class="error">', '</div>'); ?></div>
						<div class="col-sm-6 form-group"><label>Miễn phí vận chuyển cho đơn từ</label><div class="input-group"><input type="number" name="free_ship_min" class="form-control" step="100000" value="<?php echo e(set_value('free_ship_min', $row['free_ship_min'])); ?>"><span class="input-group-addon">₫</span></div><small class="text-muted">Nhập 0 để luôn tính phí</small></div>
					</div>
					<h4 style="margin-top:10px"><i class="fa fa-globe"></i> Website</h4>
					<div class="form-group"><label>Tên website (SEO)</label><input type="text" name="title" class="form-control" value="<?php echo e(set_value('title', $row['title'])); ?>"></div>
					<div class="form-group"><label>Mô tả (SEO)</label><textarea name="description" class="form-control" rows="3"><?php echo e(set_value('description', $row['description'])); ?></textarea></div>
					<button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Lưu cấu hình</button>
				</div>
			</form>
			<div>
				<div class="adm-form-card">
					<h4><i class="fa fa-store"></i> Thông tin cửa hàng <small class="text-muted">(file .env)</small></h4>
					<dl class="adm-dl" style="grid-template-columns:110px 1fr">
						<dt>Tên shop</dt><dd><b><?php echo e(shop_name()); ?></b></dd>
						<dt>Hotline</dt><dd><?php echo e(env('SHOP_HOTLINE')); ?></dd>
						<dt>Email</dt><dd><?php echo e(env('SHOP_EMAIL')); ?></dd>
						<dt>Địa chỉ</dt><dd><?php echo e(env('SHOP_ADDRESS')); ?></dd>
					</dl>
				</div>
				<div class="adm-form-card">
					<h4><i class="fa fa-plug"></i> Kết nối dịch vụ</h4>
					<dl class="adm-dl" style="grid-template-columns:110px 1fr">
						<dt>Email SMTP</dt><dd><?php echo $mailOk ? '<span class="st-badge st-success">Đã cấu hình</span> '.e(env('MAIL_HOST')).':'.e(env('MAIL_PORT')) : '<span class="st-badge st-danger">Chưa cấu hình</span>'; ?><br><small class="text-muted">Gửi từ: <?php echo e(env('MAIL_FROM_ADDRESS')); ?></small></dd>
						<dt>VNPAY</dt><dd><?php echo $vnpOk ? '<span class="st-badge st-success">Đã cấu hình</span> TMN: '.e(env('VNPAY_TMN_CODE')) : '<span class="st-badge st-danger">Chưa cấu hình</span>'; ?><br><small class="text-muted"><?php echo strpos(env('VNPAY_URL', ''), 'sandbox') !== FALSE ? 'Môi trường Sandbox (demo)' : 'Môi trường thật'; ?></small></dd>
						<dt>Return URL</dt><dd><small><?php echo e(base_url('thanh-toan/vnpay-return')); ?></small></dd>
						<dt>IPN URL</dt><dd><small><?php echo e(base_url('api/vnpay-ipn')); ?></small></dd>
					</dl>
					<form method="post" action="admin/configuration/test_mail" style="display:flex;gap:8px;margin-top:14px">
						<input type="email" name="to" class="form-control" value="<?php echo e(env('SHOP_EMAIL')); ?>">
						<button class="btn btn-dark" type="submit" style="white-space:nowrap"><i class="fa fa-paper-plane"></i> Gửi mail thử</button>
					</form>
				</div>
			</div>
		</div>
	</section>
</div>
