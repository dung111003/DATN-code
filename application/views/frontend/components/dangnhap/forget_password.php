<section class="ms-auth">
	<div class="container">
		<div class="ms-auth__card">
			<div class="ms-auth__icon"><i class="fa fa-key"></i></div>
			<h1>Quên mật khẩu</h1>
			<p class="ms-muted">Nhập email đã đăng ký, chúng tôi sẽ gửi liên kết để đặt lại mật khẩu.</p>
			<?php if ( ! empty($success)): ?><div class="ms-alert ms-alert--success"><i class="fa fa-check-circle"></i> <?php echo e($success); ?></div><?php endif; ?>
			<form method="post" action="quen-mat-khau">
				<div class="ms-field">
					<label>Email</label>
					<input type="email" name="email" class="form-control" value="<?php echo e(set_value('email')); ?>">
					<?php echo form_error('email', '<small class="ms-err">', '</small>'); ?>
				</div>
				<button type="submit" class="ms-btn ms-btn--lg ms-btn--block">Gửi liên kết đặt lại</button>
			</form>
			<div class="ms-auth__links"><a href="dang-nhap"><i class="fa fa-arrow-left"></i> Quay lại đăng nhập</a></div>
		</div>
	</div>
</section>
