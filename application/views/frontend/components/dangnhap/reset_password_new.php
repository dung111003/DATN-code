<section class="ms-auth">
	<div class="container">
		<div class="ms-auth__card">
			<div class="ms-auth__icon"><i class="fa fa-lock"></i></div>
			<h1>Đặt lại mật khẩu</h1>
			<?php if ( ! empty($error)): ?>
				<div class="ms-alert ms-alert--danger"><?php echo e($error); ?></div>
				<a href="quen-mat-khau" class="ms-btn ms-btn--block">Yêu cầu liên kết mới</a>
			<?php else: ?>
				<p class="ms-muted">Tài khoản: <strong><?php echo e($row['email']); ?></strong></p>
				<form method="post" action="dat-lai-mat-khau/<?php echo e($token); ?>">
					<div class="ms-field">
						<label>Mật khẩu mới</label>
						<input type="password" name="password" class="form-control">
						<?php echo form_error('password', '<small class="ms-err">', '</small>'); ?>
					</div>
					<div class="ms-field">
						<label>Nhập lại mật khẩu mới</label>
						<input type="password" name="re_password" class="form-control">
						<?php echo form_error('re_password', '<small class="ms-err">', '</small>'); ?>
					</div>
					<button type="submit" class="ms-btn ms-btn--lg ms-btn--block">Cập nhật mật khẩu</button>
				</form>
			<?php endif; ?>
		</div>
	</div>
</section>
