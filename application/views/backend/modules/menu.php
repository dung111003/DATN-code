<?php
$CI =& get_instance();
$pending = (int) $CI->db->query("SELECT COUNT(*) n FROM db_order WHERE trash = 1 AND status = 0")->row()->n;
$newReviews = $CI->db->table_exists('db_review') ? (int) $CI->db->query("SELECT COUNT(*) n FROM db_review WHERE created_at >= ?", array(date('Y-m-d', strtotime('-7 days'))))->row()->n : 0;
$c = isset($com) ? strtolower($com) : '';
$item = function ($key, $url, $icon, $label, $badge = '') use ($c) {
	$active = in_array($c, (array) $key) ? ' class="active"' : '';
	return '<li'.$active.'><a href="'.$url.'"><i class="fa '.$icon.'"></i> <span>'.$label.'</span>'.$badge.'</a></li>';
};
?>
<aside class="main-sidebar">
	<section class="sidebar">
		<?php $avatar = ( ! empty($user['img']) && is_file(FCPATH.'public/images/admin/'.$user['img'])) ? $user['img'] : 'user.png'; ?>
		<div class="user-panel">
			<a class="adm-me" href="admin/useradmin/update/<?php echo (int) $user['id']; ?>" title="Hồ sơ của tôi">
				<span class="adm-me__avatar"><img src="public/images/admin/<?php echo e($avatar); ?>" alt=""><i></i></span>
				<span class="adm-me__info">
					<strong><?php echo e($user['fullname']); ?></strong>
					<small><?php echo (int) $user['role'] === 1 ? '<i class="fa fa-shield"></i> Quản trị viên' : '<i class="fa fa-user"></i> Nhân viên'; ?></small>
				</span>
			</a>
		</div>
		<ul class="sidebar-menu">
			<li class="header">TỔNG QUAN</li>
			<?php echo $item('dashboard', 'admin', 'fa-th-large', 'Dashboard'); ?>
			<?php echo $item('report', 'admin/report', 'fa-bar-chart', 'Báo cáo thống kê'); ?>

			<li class="header">BÁN HÀNG</li>
			<?php echo $item('orders', 'admin/orders', 'fa-shopping-cart', 'Đơn hàng', $pending ? '<span class="pull-right-container"><small class="label pull-right bg-red">'.$pending.'</small></span>' : ''); ?>
			<?php echo $item('coupon', 'admin/coupon', 'fa-ticket', 'Voucher'); ?>
			<?php echo $item('customer', 'admin/customer', 'fa-users', 'Khách hàng'); ?>
			<?php echo $item('review', 'admin/review', 'fa-star', 'Đánh giá', $newReviews ? '<span class="pull-right-container"><small class="label pull-right bg-yellow">'.$newReviews.'</small></span>' : ''); ?>

			<li class="header">SẢN PHẨM</li>
			<?php echo $item('product', 'admin/product', 'fa-cube', 'Sản phẩm'); ?>
			<?php echo $item('category', 'admin/category', 'fa-sitemap', 'Danh mục'); ?>
			<?php echo $item('producer', 'admin/producer', 'fa-truck', 'Nhà cung cấp'); ?>

			<li class="header">NỘI DUNG</li>
			<?php echo $item('content', 'admin/content', 'fa-newspaper-o', 'Tin tức'); ?>
			<?php echo $item('sliders', 'admin/sliders', 'fa-picture-o', 'Banner / Slider'); ?>
			<?php echo $item('contact', 'admin/contact', 'fa-envelope-o', 'Liên hệ'); ?>

			<li class="header">HỆ THỐNG</li>
			<?php echo $item('configuration', 'admin/configuration/update', 'fa-cog', 'Cấu hình'); ?>
			<?php if ((int) $user['role'] === 1) echo $item('useradmin', 'admin/useradmin', 'fa-user-secret', 'Nhân viên'); ?>
			<li><a href="admin/user/logout"><i class="fa fa-sign-out text-red"></i> <span>Đăng xuất</span></a></li>
		</ul>
	</section>
</aside>
