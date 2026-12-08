<section class="ms-auth">
	<div class="container">
		<div class="ms-auth__card ms-auth__card--wide">
			<div class="ms-auth__icon"><i class="fa fa-user-plus"></i></div>
			<h1>Tạo tài khoản</h1>
			<p class="ms-muted">Đăng ký thành viên để nhận ngay <strong style="color:var(--red)">voucher giảm 10%</strong> cho đơn hàng đầu tiên</p>
			<form method="post" action="dang-ky" class="ms-form-grid">
				<div class="ms-field ms-field--full">
					<label>Họ và tên <b>*</b></label>
					<input type="text" name="name" class="form-control" value="<?php echo e(set_value('name')); ?>">
					<?php echo form_error('name', '<small class="ms-err">', '</small>'); ?>
				</div>
				<div class="ms-field">
					<label>Tên đăng nhập <b>*</b></label>
					<input type="text" name="username" class="form-control" value="<?php echo e(set_value('username')); ?>" placeholder="Tối thiểu 6 ký tự">
					<?php echo form_error('username', '<small class="ms-err">', '</small>'); ?>
				</div>
				<div class="ms-field">
					<label>Số điện thoại <b>*</b></label>
					<input type="tel" name="phone" class="form-control" value="<?php echo e(set_value('phone')); ?>">
					<?php echo form_error('phone', '<small class="ms-err">', '</small>'); ?>
				</div>
				<div class="ms-field ms-field--full">
					<label>Email <b>*</b></label>
					<input type="email" name="email" class="form-control" value="<?php echo e(set_value('email')); ?>">
					<?php echo form_error('email', '<small class="ms-err">', '</small>'); ?>
				</div>
				<div class="ms-field">
					<label>Mật khẩu <b>*</b></label>
					<input type="password" name="password" class="form-control">
					<?php echo form_error('password', '<small class="ms-err">', '</small>'); ?>
				</div>
				<div class="ms-field">
					<label>Nhập lại mật khẩu <b>*</b></label>
					<input type="password" name="re_password" class="form-control">
					<?php echo form_error('re_password', '<small class="ms-err">', '</small>'); ?>
				</div>
				<div class="ms-field--full"><button type="submit" class="ms-btn ms-btn--lg ms-btn--block">Đăng ký</button></div>
			</form>
			<div class="ms-auth__links"><span></span><span>Đã có tài khoản? <a href="dang-nhap">Đăng nhập</a></span></div>
		</div>
	</div>
</section>
