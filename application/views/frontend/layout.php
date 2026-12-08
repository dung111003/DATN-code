<?php
$CI =& get_instance();
$CI->load->library('Shopcart');
$CI->load->model('Mcatalog');
$shopcart = $CI->shopcart;
$cartQty = $shopcart->total_qty();
$cartTotal = $shopcart->subtotal();
$menuTree = $CI->Mcatalog->category_tree();
$customer = $this->session->userdata('sessionKhachHang');
?><!DOCTYPE html>
<html lang="vi">
<head>
	<base href="<?php echo base_url(); ?>">
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="description" content="<?php echo e(shop_name()); ?> - Điện thoại, laptop, tablet, đồng hồ, phụ kiện chính hãng giá tốt">
	<title><?php echo isset($title) ? e($title) : e(shop_name()); ?></title>
	<link rel="icon" type="image/png" href="public/images/cart2.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link href="public/css/bootstrap.css" rel="stylesheet">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/all.css">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/v4-shims.css">
	<link href="public/css/owl.carousel.min.css" rel="stylesheet">
	<link rel="stylesheet" href="public/css/style-jc.css">
	<link href="public/css/style.css" rel="stylesheet">
	<link href="public/css/flexslider.css" rel="stylesheet">
	<link href="public/css/shop.css?v=<?php echo @filemtime(FCPATH.'public/css/shop.css'); ?>" rel="stylesheet">
	<script src="public/js/jquery-2.2.3.min.js"></script>
	<script>window.BASE_URL = <?php echo json_encode(base_url()); ?>;</script>
</head>
<body class="ms-body page-<?php echo isset($com) ? e(strtolower($com)) : ''; ?>">

<!-- TOP STRIP -->
<div class="ms-topbar">
	<div class="container">
		<div class="ms-topbar__left">
			<span><i class="fa fa-phone"></i> Hotline: <strong><?php echo e(env('SHOP_HOTLINE')); ?></strong></span>
			<span class="hidden-xs"><i class="fa fa-envelope-o"></i> <?php echo e(env('SHOP_EMAIL', '')); ?></span>
			<span class="hidden-xs hidden-sm"><i class="fa fa-truck"></i> Miễn phí giao hàng đơn từ <?php echo money($shopcart->free_ship_min()); ?></span>
		</div>
		<div class="ms-topbar__right">
			<a href="tra-cuu-don-hang"><i class="fa fa-search"></i> Tra cứu đơn hàng</a>
			<a href="tin-tuc" class="hidden-xs">Tin tức</a>
			<a href="lien-he" class="hidden-xs">Liên hệ</a>
			<?php if ($customer): ?>
				<a href="thong-tin-khach-hang"><i class="fa fa-user-circle"></i> <?php echo e($this->session->userdata('sessionKhachHang_name')); ?></a>
				<a href="dang-xuat">Đăng xuất</a>
			<?php else: ?>
				<a href="dang-nhap">Đăng nhập</a>
				<a href="dang-ky">Đăng ký</a>
			<?php endif; ?>
		</div>
	</div>
</div>

<!-- HEADER -->
<header class="ms-header">
	<div class="container ms-header__inner">
		<button class="ms-burger visible-xs visible-sm" type="button" onclick="document.body.classList.toggle('ms-nav-open')" aria-label="Menu"><i class="fa fa-bars"></i></button>
		<a class="ms-logo" href="<?php echo base_url(); ?>">
			<img src="public/images/loho3.png" alt="<?php echo e(shop_name()); ?>">
			<span><strong><?php echo e(shop_name()); ?></strong><small>Chính hãng · Giá tốt</small></span>
		</a>
		<form class="ms-search" action="tim-kiem" method="get" role="search" autocomplete="off">
			<select name="cat" class="hidden-xs" aria-label="Danh mục">
				<option value="">Tất cả</option>
				<?php foreach ($menuTree as $c): ?>
					<option value="<?php echo e($c['link']); ?>" <?php echo ($this->input->get('cat') === $c['link']) ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" name="q" value="<?php echo e($this->input->get('q') ?: $this->input->get('search')); ?>" placeholder="Bạn tìm gì hôm nay? iPhone 15, Galaxy S23, laptop gaming...">
			<button type="submit" aria-label="Tìm kiếm"><i class="fa fa-search"></i></button>
		</form>
		<div class="ms-actions">
			<a class="ms-action hidden-xs" href="<?php echo $customer ? 'thong-tin-khach-hang' : 'dang-nhap'; ?>">
				<i class="fa fa-user-o"></i>
				<span><small><?php echo $customer ? 'Xin chào' : 'Đăng nhập'; ?></small><strong><?php echo $customer ? e(mb_strimwidth($this->session->userdata('sessionKhachHang_name'), 0, 16, '…')) : 'Tài khoản'; ?></strong></span>
			</a>
			<a class="ms-action ms-action--cart" href="gio-hang">
				<span class="ms-action__icon"><i class="fa fa-shopping-bag"></i><b class="ms-cart-count" data-cart-count><?php echo (int) $cartQty; ?></b></span>
				<span class="hidden-xs"><small>Giỏ hàng</small><strong data-cart-total><?php echo money($cartTotal); ?></strong></span>
			</a>
		</div>
	</div>
</header>

<!-- NAV -->
<nav class="ms-nav">
	<div class="container">
		<ul class="ms-nav__list">
			<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
			<li><a href="san-pham">Tất cả sản phẩm</a></li>
			<?php foreach ($menuTree as $c): ?>
				<li class="<?php echo ! empty($c['children']) ? 'has-sub' : ''; ?>">
					<a href="san-pham/<?php echo e($c['link']); ?>"><?php echo e($c['name']); ?><?php if ( ! empty($c['children'])): ?> <i class="fa fa-angle-down"></i><?php endif; ?></a>
					<?php if ( ! empty($c['children'])): ?>
						<div class="ms-sub">
							<?php foreach ($c['children'] as $s): ?>
								<a href="san-pham/<?php echo e($s['link']); ?>"><?php echo e($s['name']); ?> <em><?php echo (int) $s['total']; ?></em></a>
							<?php endforeach; ?>
							<a class="ms-sub__all" href="san-pham/<?php echo e($c['link']); ?>">Xem tất cả <?php echo e($c['name']); ?> →</a>
						</div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
			<li><a href="san-pham?sale=1" class="ms-nav__hot"><i class="fa fa-bolt"></i> Khuyến mãi</a></li>
			<li><a href="tin-tuc">Tin tức</a></li>
			<li><a href="gioi-thieu">Giới thiệu</a></li>
			<li><a href="lien-he">Liên hệ</a></li>
		</ul>
	</div>
</nav>
<div class="ms-nav-backdrop" onclick="document.body.classList.remove('ms-nav-open')"></div>

<!-- CONTENT -->
<main class="ms-main">
<?php
if (isset($com, $view)) {
	$this->load->view('frontend/components/'.$com.'/'.$view);
}
?>
</main>

<!-- FOOTER -->
<footer class="ms-footer">
	<div class="ms-footer__perks">
		<div class="container">
			<div class="ms-perk"><i class="fa fa-truck"></i><div><strong>Giao hàng toàn quốc</strong><span>Miễn phí đơn từ <?php echo money($shopcart->free_ship_min()); ?></span></div></div>
			<div class="ms-perk"><i class="fa fa-shield"></i><div><strong>Hàng chính hãng 100%</strong><span>Bảo hành 12 tháng</span></div></div>
			<div class="ms-perk"><i class="fa fa-refresh"></i><div><strong>Đổi trả 30 ngày</strong><span>1 đổi 1 nếu lỗi NSX</span></div></div>
			<div class="ms-perk"><i class="fa fa-credit-card"></i><div><strong>Thanh toán an toàn</strong><span>COD · VNPAY · ATM · QR</span></div></div>
		</div>
	</div>
	<div class="container ms-footer__main">
		<div class="ms-footer__col ms-footer__brand">
			<a class="ms-logo ms-logo--light" href="<?php echo base_url(); ?>"><img src="public/images/loho3.png" alt=""><span><strong><?php echo e(shop_name()); ?></strong><small>Uy tín · Chất lượng · Nhanh chóng</small></span></a>
			<p>Hệ thống bán lẻ điện thoại, laptop, máy tính bảng, đồng hồ và phụ kiện chính hãng với giá tốt nhất.</p>
			<div class="ms-social">
				<a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
				<a href="#" aria-label="Youtube"><i class="fab fa-youtube"></i></a>
				<a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
				<a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
			</div>
		</div>
		<div class="ms-footer__col">
			<h4>Danh mục</h4>
			<?php foreach (array_slice($menuTree, 0, 6) as $c): ?>
				<a href="san-pham/<?php echo e($c['link']); ?>"><?php echo e($c['name']); ?></a>
			<?php endforeach; ?>
		</div>
		<div class="ms-footer__col">
			<h4>Hỗ trợ khách hàng</h4>
			<a href="tra-cuu-don-hang">Tra cứu đơn hàng</a>
			<a href="gioi-thieu">Hướng dẫn mua hàng</a>
			<a href="gioi-thieu">Chính sách đổi trả</a>
			<a href="gioi-thieu">Chính sách bảo hành</a>
			<a href="lien-he">Liên hệ góp ý</a>
		</div>
		<div class="ms-footer__col">
			<h4>Liên hệ</h4>
			<p><i class="fa fa-map-marker"></i> <?php echo e(env('SHOP_ADDRESS', '')); ?></p>
			<p><i class="fa fa-phone"></i> <?php echo e(env('SHOP_HOTLINE', '')); ?></p>
			<p><i class="fa fa-envelope-o"></i> <?php echo e(env('SHOP_EMAIL', '')); ?></p>
			<div class="ms-paylogos"><span>COD</span><span class="vnpay">VNPAY</span><span>ATM</span><span>VISA</span></div>
		</div>
	</div>
	<div class="ms-footer__bottom">
		<div class="container">© <?php echo date('Y'); ?> <?php echo e(shop_name()); ?>. Thiết kế bởi đội ngũ <?php echo e(shop_name()); ?>.</div>
	</div>
</footer>

<a href="#" class="ms-totop" aria-label="Lên đầu trang" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;"><i class="fa fa-angle-up"></i></a>
<div class="ms-toasts" id="ms-toasts"></div>

<script src="public/js/bootstrap.js"></script>
<script src="public/js/owl.carousel.js"></script>
<script src="public/js/jquery.flexslider.js"></script>
<script src="public/js/shop.js?v=<?php echo @filemtime(FCPATH.'public/js/shop.js'); ?>"></script>
<?php if ($msg = $this->session->flashdata('toast')): ?>
<script>$(function(){ MS.toast(<?php echo json_encode($msg['message']); ?>, <?php echo json_encode($msg['type']); ?>); });</script>
<?php endif; ?>

<script src="https://www.gstatic.com/dialogflow-console/fast/messenger/bootstrap.js?v=1"></script>
<df-messenger intent="WELCOME" chat-title="Tư vấn" agent-id="c8ce3972-e0e4-4ed7-950b-a61625e8c26c" language-code="vi"></df-messenger>
</body>
</html>
