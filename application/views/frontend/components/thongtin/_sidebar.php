<aside>
	<div class="ms-panel ms-profile">
		<div class="ms-avatar"><?php echo e(mb_strtoupper(mb_substr(trim($info['fullname']), 0, 1))); ?></div>
		<h3><?php echo e($info['fullname']); ?></h3>
		<span class="ms-muted">@<?php echo e($info['username']); ?> · Thành viên từ <?php echo vn_date($info['created'], 'm/Y'); ?></span>
		<form class="ms-profile__info" method="post" action="thongtin/profile">
			<div><i class="fa fa-envelope-o"></i><span><?php echo e($info['email']); ?></span></div>
			<div class="ms-field"><label>Họ và tên</label><input class="form-control" name="fullname" value="<?php echo e($info['fullname']); ?>"></div>
			<div class="ms-field"><label>Số điện thoại</label><input class="form-control" name="phone" value="<?php echo e($info['phone']); ?>"></div>
			<div class="ms-field"><label>Địa chỉ mặc định</label><input class="form-control" name="address" value="<?php echo e($info['address']); ?>"></div>
			<button class="ms-btn ms-btn--block" type="submit"><i class="fa fa-save"></i> Lưu thông tin</button>
		</form>
		<a href="reset_password" class="ms-btn ms-btn--ghost ms-btn--block"><i class="fa fa-key"></i> Đổi mật khẩu</a>
		<a href="dang-xuat" class="ms-btn ms-btn--ghost ms-btn--block"><i class="fa fa-sign-out"></i> Đăng xuất</a>
	</div>
</aside>
