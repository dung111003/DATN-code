<section class="ms-auth">
	<div class="container">
		<div class="ms-auth__card">
			<div class="ms-auth__icon"><i class="fa fa-user"></i></div>
			<h1>Đăng nhập</h1>
			<p class="ms-muted">Theo dõi đơn hàng, nhận ưu đãi dành riêng cho thành viên</p>
			<?php if ( ! empty($error)): ?><div class="ms-alert ms-alert--danger"><i class="fa fa-exclamation-circle"></i> <?php echo e($error); ?></div><?php endif; ?>
			<form method="post" action="dang-nhap">
				<div class="ms-field">
					<label>Tên đăng nhập hoặc email</label>
					<input type="text" name="username" class="form-control" value="<?php echo e(set_value('username')); ?>" autofocus>
					<?php echo form_error('username', '<small class="ms-err">', '</small>'); ?>
				</div>
				<div class="ms-field">
					<label>Mật khẩu</label>
					<input type="password" name="password" class="form-control">
					<?php echo form_error('password', '<small class="ms-err">', '</small>'); ?>
				</div>
				<button type="submit" class="ms-btn ms-btn--lg ms-btn--block">Đăng nhập</button>
			</form>
			<div class="ms-auth__links">
				<a href="quen-mat-khau">Quên mật khẩu?</a>
				<span>Chưa có tài khoản? <a href="dang-ky">Đăng ký ngay</a></span>
			</div>
		</div>
	</div>
</section>
