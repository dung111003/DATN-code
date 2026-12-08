<?php
$CI =& get_instance();
$counts = $CI->db->query("SELECT SUM(status = 0 AND NOT (payment_type = 1 AND payment_status <> 1)) AS pending,
	SUM(status = 1) AS shipping, SUM(status = 0 AND payment_type = 1 AND payment_status <> 1) AS await_pay
	FROM db_order WHERE trash = 1")->row_array();
$newContacts = (int) $CI->db->where('status', 0)->where('trash', 1)->count_all_results('db_contact');
$bell = (int) $counts['pending'] + $newContacts;
$image = ( ! empty($user['img']) && is_file(FCPATH.'public/images/admin/'.$user['img'])) ? $user['img'] : 'user.png';
?>
<header class="main-header">
	<a href="<?php echo base_url(); ?>admin" class="logo">
		<span class="logo-mini"><b>M</b>S</span>
		<span class="logo-lg"><img src="public/images/loho3.png" alt=""> <b><?php echo e(shop_name()); ?></b></span>
	</a>
	<nav class="navbar navbar-static-top">
		<a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button"><span class="sr-only">Menu</span></a>
		<form class="adm-topsearch hidden-xs" action="admin/orders" method="get">
			<i class="fa fa-search"></i>
			<input type="text" name="q" placeholder="Tìm đơn hàng theo mã, tên, SĐT...">
		</form>
		<div class="navbar-custom-menu">
			<ul class="nav navbar-nav">
				<li class="dropdown notifications-menu">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<i class="fa fa-bell-o"></i>
						<?php if ($bell > 0): ?><span class="label label-danger"><?php echo $bell; ?></span><?php endif; ?>
					</a>
					<ul class="dropdown-menu">
						<li class="header">Thông báo</li>
						<li>
							<ul class="menu">
								<li><a href="admin/orders?status=0"><i class="fa fa-clock-o text-yellow"></i> <?php echo (int) $counts['pending']; ?> đơn hàng chờ duyệt</a></li>
								<li><a href="admin/orders?status=await_pay"><i class="fa fa-credit-card text-aqua"></i> <?php echo (int) $counts['await_pay']; ?> đơn chờ thanh toán VNPAY</a></li>
								<li><a href="admin/orders?status=1"><i class="fa fa-truck text-blue"></i> <?php echo (int) $counts['shipping']; ?> đơn đang giao</a></li>
								<li><a href="admin/contact"><i class="fa fa-envelope text-red"></i> <?php echo $newContacts; ?> liên hệ mới</a></li>
							</ul>
						</li>
						<li class="footer"><a href="admin/orders">Xem tất cả đơn hàng</a></li>
					</ul>
				</li>
				<li><a target="_blank" href="<?php echo base_url(); ?>" title="Xem website"><i class="fa fa-external-link"></i> <span class="hidden-xs">Website</span></a></li>
				<li class="dropdown user user-menu">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
						<img src="public/images/admin/<?php echo e($image); ?>" class="user-image" alt="">
						<span class="hidden-xs"><?php echo e($user['fullname']); ?></span>
					</a>
					<ul class="dropdown-menu">
						<li class="user-header">
							<img src="public/images/admin/<?php echo e($image); ?>" class="img-circle" alt="">
							<p><?php echo e($user['fullname']); ?><small><?php echo (int) $user['role'] === 1 ? 'Quản trị viên' : 'Nhân viên'; ?> · <?php echo e($user['email']); ?></small></p>
						</li>
						<li class="user-footer">
							<div class="pull-left"><a href="admin/useradmin/update/<?php echo (int) $user['id']; ?>" class="btn btn-default btn-flat">Hồ sơ</a></div>
							<div class="pull-right"><a href="admin/user/logout" class="btn btn-default btn-flat">Đăng xuất</a></div>
						</li>
					</ul>
				</li>
			</ul>
		</div>
	</nav>
</header>
