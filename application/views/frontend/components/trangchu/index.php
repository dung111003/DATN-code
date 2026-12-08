<?php
$catIcons = array('dien-thoai' => 'fa-mobile', 'laptop' => 'fa-laptop', 'tablet' => 'fa-tablet', 'dong-ho' => 'fa-clock-o', 'phu-kien' => 'fa-headphones');
?>
<!-- HERO -->
<section class="ms-hero">
	<div class="container ms-hero__grid">
		<aside class="ms-hero__cats hidden-xs hidden-sm">
			<?php foreach ($tree as $c): ?>
				<a href="san-pham/<?php echo e($c['link']); ?>"><i class="fa <?php echo isset($catIcons[$c['link']]) ? $catIcons[$c['link']] : 'fa-tag'; ?>"></i> <?php echo e($c['name']); ?> <i class="fa fa-angle-right pull-right"></i></a>
			<?php endforeach; ?>
			<a href="san-pham?sale=1" class="hot"><i class="fa fa-bolt"></i> Khuyến mãi hot <i class="fa fa-angle-right pull-right"></i></a>
		</aside>
		<div class="ms-hero__slider">
			<div class="owl-carousel ms-hero-owl">
				<?php foreach ($banners as $b): ?>
					<a class="item" href="<?php echo $b['link'] ? e($b['link']) : 'san-pham'; ?>"><img src="public/images/banners/<?php echo e($b['img']); ?>" alt="<?php echo e($b['name']); ?>"></a>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="ms-hero__side hidden-xs">
			<a href="san-pham/dien-thoai"><img src="public/images/t1.jpg" alt=""></a>
			<a href="san-pham/apple"><img src="public/images/t2.jpg" alt=""></a>
		</div>
	</div>
</section>

<!-- QUICK CATEGORIES -->
<section class="container ms-quickcats">
	<?php foreach ($tree as $c): ?>
		<a href="san-pham/<?php echo e($c['link']); ?>">
			<span><i class="fa <?php echo isset($catIcons[$c['link']]) ? $catIcons[$c['link']] : 'fa-tag'; ?>"></i></span>
			<strong><?php echo e($c['name']); ?></strong>
			<small><?php echo (int) $c['total']; ?> sản phẩm</small>
		</a>
	<?php endforeach; ?>
</section>

<?php if ($vouchers): ?>
<!-- VOUCHERS -->
<section class="container ms-section">
	<div class="ms-section__head"><h2><i class="fa fa-ticket"></i> Voucher hot hôm nay</h2></div>
	<div class="ms-voucher-row">
		<?php foreach ($vouchers as $v): ?>
			<div class="ms-voucher ms-voucher--big">
				<div class="ms-voucher__left"><?php echo $v['type'] === 'percent' ? (int) $v['discount'].'%' : round($v['discount'] / 1000).'K'; ?><small>OFF</small></div>
				<div class="ms-voucher__body">
					<strong><?php echo voucher_label($v); ?></strong>
					<small><?php echo (int) $v['payment_limit'] > 0 ? 'Đơn từ '.money($v['payment_limit']) : 'Mọi đơn hàng'; ?> · HSD <?php echo vn_date($v['expiration_date'], 'd/m'); ?></small>
					<span class="ms-code" onclick="navigator.clipboard&&navigator.clipboard.writeText('<?php echo e($v['code']); ?>');MS.toast('Đã sao chép mã <?php echo e($v['code']); ?>','success')" title="Sao chép"><?php echo e($v['code']); ?> <i class="fa fa-copy"></i></span>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ($flash): ?>
<!-- FLASH SALE -->
<section class="container ms-section">
	<div class="ms-flash">
		<div class="ms-flash__head">
			<h2><i class="fa fa-bolt"></i> FLASH SALE</h2>
			<span class="ms-flash__timer" id="flash-timer">Kết thúc sau <b>--</b>:<b>--</b>:<b>--</b></span>
			<a href="san-pham?sale=1&amp;sort=discount">Xem tất cả <i class="fa fa-angle-right"></i></a>
		</div>
		<div class="owl-carousel ms-owl">
			<?php foreach ($flash as $p) $this->load->view('frontend/modules/product_card', array('p' => $p)); ?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- BEST SELLER -->
<section class="container ms-section">
	<div class="ms-section__head"><h2>Sản phẩm bán chạy</h2><a href="san-pham?sort=bestseller">Xem tất cả <i class="fa fa-angle-right"></i></a></div>
	<div class="owl-carousel ms-owl">
		<?php foreach ($bestseller as $p) $this->load->view('frontend/modules/product_card', array('p' => $p)); ?>
	</div>
</section>

<?php foreach ($sections as $s): ?>
<section class="container ms-section">
	<div class="ms-section__head">
		<h2><?php echo e($s['cat']['name']); ?> nổi bật</h2>
		<div class="ms-section__tabs hidden-xs">
			<?php foreach (array_slice($s['cat']['children'], 0, 6) as $sub): ?>
				<a href="san-pham/<?php echo e($sub['link']); ?>"><?php echo e($sub['name']); ?></a>
			<?php endforeach; ?>
		</div>
		<a href="san-pham/<?php echo e($s['cat']['link']); ?>">Xem tất cả <i class="fa fa-angle-right"></i></a>
	</div>
	<div class="ms-grid ms-grid--5">
		<?php foreach (array_slice($s['list'], 0, 10) as $p) $this->load->view('frontend/modules/product_card', array('p' => $p)); ?>
	</div>
</section>
<?php endforeach; ?>

<?php if ($news): ?>
<section class="container ms-section">
	<div class="ms-section__head"><h2>Tin tức công nghệ</h2><a href="tin-tuc">Xem tất cả <i class="fa fa-angle-right"></i></a></div>
	<div class="ms-news">
		<?php foreach ($news as $n): ?>
			<a class="ms-news__item" href="tin-tuc/<?php echo e($n['alias']); ?>">
				<span class="ms-news__img"><img loading="lazy" src="public/images/posts/<?php echo e($n['img']); ?>" alt=""></span>
				<span class="ms-news__body">
					<small><i class="fa fa-calendar"></i> <?php echo vn_date($n['created'], 'd/m/Y'); ?></small>
					<strong><?php echo e($n['title']); ?></strong>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<script>
(function () {
	var el = document.getElementById('flash-timer'); if (!el) return;
	var end = new Date(); end.setHours(23, 59, 59, 0);
	function tick() {
		var d = Math.max(0, Math.floor((end - new Date()) / 1000)), b = el.getElementsByTagName('b');
		b[0].textContent = ('0' + Math.floor(d / 3600)).slice(-2);
		b[1].textContent = ('0' + Math.floor(d % 3600 / 60)).slice(-2);
		b[2].textContent = ('0' + d % 60).slice(-2);
	}
	tick(); setInterval(tick, 1000);
})();
</script>
