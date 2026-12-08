<section class="container">
	<ol class="ms-breadcrumb">
		<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
		<li class="active">Liên hệ</li>
	</ol>
	<div class="ms-contact">
		<div class="ms-panel ms-contact__info">
			<h1>Liên hệ với chúng tôi</h1>
			<p class="ms-muted">Đội ngũ chăm sóc khách hàng luôn sẵn sàng hỗ trợ bạn từ 8:00 - 21:30 tất cả các ngày trong tuần.</p>
			<div class="ms-contact__item"><i class="fa fa-map-marker"></i><div><strong>Địa chỉ</strong><span><?php echo e(env('SHOP_ADDRESS')); ?></span></div></div>
			<div class="ms-contact__item"><i class="fa fa-phone"></i><div><strong>Hotline</strong><span><?php echo e(env('SHOP_HOTLINE')); ?></span></div></div>
			<div class="ms-contact__item"><i class="fa fa-envelope-o"></i><div><strong>Email</strong><span><?php echo e(env('SHOP_EMAIL')); ?></span></div></div>
			<div class="ms-contact__item"><i class="fa fa-clock-o"></i><div><strong>Giờ mở cửa</strong><span>8:00 - 21:30 (kể cả Chủ nhật, ngày lễ)</span></div></div>
		</div>
		<div class="ms-panel">
			<h3 class="ms-panel__title"><i class="fa fa-paper-plane" style="color:var(--red)"></i> Gửi tin nhắn / góp ý</h3>
			<form method="post" action="lien-he" class="ms-form-grid">
				<div class="ms-field"><label>Họ và tên <b>*</b></label><input type="text" name="fullname" class="form-control" value="<?php echo e(set_value('fullname')); ?>"><?php echo form_error('fullname', '<small class="ms-err">', '</small>'); ?></div>
				<div class="ms-field"><label>Số điện thoại <b>*</b></label><input type="tel" name="phone" class="form-control" value="<?php echo e(set_value('phone')); ?>"><?php echo form_error('phone', '<small class="ms-err">', '</small>'); ?></div>
				<div class="ms-field ms-field--full"><label>Email <b>*</b></label><input type="email" name="email" class="form-control" value="<?php echo e(set_value('email')); ?>"><?php echo form_error('email', '<small class="ms-err">', '</small>'); ?></div>
				<div class="ms-field ms-field--full"><label>Tiêu đề <b>*</b></label><input type="text" name="title" class="form-control" value="<?php echo e(set_value('title')); ?>"><?php echo form_error('title', '<small class="ms-err">', '</small>'); ?></div>
				<div class="ms-field ms-field--full"><label>Nội dung <b>*</b></label><textarea name="content" rows="5" class="form-control" maxlength="255"><?php echo e(set_value('content')); ?></textarea><?php echo form_error('content', '<small class="ms-err">', '</small>'); ?></div>
				<div class="ms-field--full"><button type="submit" class="ms-btn ms-btn--lg"><i class="fa fa-paper-plane"></i> Gửi tin nhắn</button></div>
			</form>
		</div>
	</div>
</section>
