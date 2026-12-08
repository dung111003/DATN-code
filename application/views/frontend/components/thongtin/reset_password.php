<section class="ms-auth">
	<div class="container">
		<div class="ms-auth__card">
			<div class="ms-auth__icon"><i class="fa fa-key"></i></div>
			<h1>Đổi mật khẩu</h1>
			<p class="ms-muted">Tài khoản: <strong><?php echo e($info['username']); ?></strong></p>
			<form method="post" action="reset_password">
				<div class="ms-field"><label>Mật khẩu hiện tại</label><input type="password" name="password_old" class="form-control"><?php echo form_error('password_old', '<small class="ms-err">', '</small>'); ?></div>
				<div class="ms-field"><label>Mật khẩu mới</label><input type="password" name="password" class="form-control"><?php echo form_error('password', '<small class="ms-err">', '</small>'); ?></div>
				<div class="ms-field"><label>Nhập lại mật khẩu mới</label><input type="password" name="re_password" class="form-control"><?php echo form_error('re_password', '<small class="ms-err">', '</small>'); ?></div>
				<button type="submit" class="ms-btn ms-btn--lg ms-btn--block">Cập nhật mật khẩu</button>
			</form>
			<div class="ms-auth__links"><a href="thong-tin-khach-hang"><i class="fa fa-arrow-left"></i> Quay lại tài khoản</a></div>
		</div>
	</div>
</section>
