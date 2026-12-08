<section class="ms-auth">
	<div class="container">
		<div class="ms-auth__card">
			<div class="ms-auth__icon"><i class="fa fa-search"></i></div>
			<h1>Tra cứu đơn hàng</h1>
			<p class="ms-muted">Nhập mã đơn hàng và email (hoặc số điện thoại) đã dùng khi đặt hàng.</p>
			<?php if ( ! empty($error)): ?><div class="ms-alert ms-alert--danger"><?php echo e($error); ?></div><?php endif; ?>
			<form method="get" action="tra-cuu-don-hang">
				<div class="ms-field">
					<label>Mã đơn hàng</label>
					<input type="text" name="code" class="form-control" value="<?php echo e($this->input->get('code')); ?>" placeholder="VD: DH261027ABCD" required>
				</div>
				<div class="ms-field">
					<label>Email hoặc số điện thoại</label>
					<input type="text" name="contact" class="form-control" value="<?php echo e($this->input->get('contact')); ?>" required>
				</div>
				<button type="submit" class="ms-btn ms-btn--lg ms-btn--block">Tra cứu</button>
			</form>
		</div>
	</div>
</section>
