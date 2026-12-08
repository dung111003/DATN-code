<section class="container">
	<ol class="ms-breadcrumb">
		<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
		<li class="active">Tin tức</li>
	</ol>
	<div class="ms-listing__head"><div><h1>Tin tức công nghệ</h1><p class="ms-muted">Cập nhật xu hướng, đánh giá và mẹo hay về thiết bị công nghệ</p></div></div>
	<?php if (empty($list)): ?>
		<div class="ms-empty"><h3>Chưa có bài viết nào</h3></div>
	<?php else: ?>
		<div class="ms-news ms-news--3">
			<?php foreach ($list as $n): ?>
				<a class="ms-news__item" href="tin-tuc/<?php echo e($n['alias']); ?>">
					<span class="ms-news__img"><img loading="lazy" src="public/images/posts/<?php echo e($n['img']); ?>" alt=""></span>
					<span class="ms-news__body">
						<small><i class="fa fa-calendar"></i> <?php echo vn_date($n['created'], 'd/m/Y'); ?></small>
						<strong><?php echo e($n['title']); ?></strong>
						<span class="ms-muted ms-news__intro"><?php echo e(mb_strimwidth(strip_tags(html_entity_decode($n['introtext'], ENT_QUOTES, 'UTF-8')), 0, 160, '…')); ?></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
		<?php echo $pagination; ?>
	<?php endif; ?>
</section>
