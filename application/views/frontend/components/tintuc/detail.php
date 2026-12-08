<section class="container">
	<ol class="ms-breadcrumb">
		<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
		<li><a href="tin-tuc">Tin tức</a></li>
		<li class="active"><?php echo e(mb_strimwidth($row['title'], 0, 60, '…')); ?></li>
	</ol>
	<div class="ms-article-layout">
		<article class="ms-page ms-article">
			<h1><?php echo e($row['title']); ?></h1>
			<div class="ms-article__meta"><i class="fa fa-calendar"></i> <?php echo vn_date($row['created']); ?> · <i class="fa fa-user"></i> <?php echo e(shop_name()); ?></div>
			<?php if ($row['img']): ?><img class="ms-article__cover" src="public/images/posts/<?php echo e($row['img']); ?>" alt=""><?php endif; ?>
			<div class="ms-article__intro"><?php echo $row['introtext']; ?></div>
			<div class="ms-richtext open"><?php echo $row['fulltext']; ?></div>
		</article>
		<aside>
			<div class="ms-panel">
				<h3 class="ms-panel__title">Bài viết mới</h3>
				<?php foreach ($latest as $n): if ($n['id'] == $row['id']) continue; ?>
					<a class="ms-side-news" href="tin-tuc/<?php echo e($n['alias']); ?>">
						<img src="public/images/posts/<?php echo e($n['img']); ?>" alt="">
						<span><strong><?php echo e($n['title']); ?></strong><small class="ms-muted"><?php echo vn_date($n['created'], 'd/m/Y'); ?></small></span>
					</a>
				<?php endforeach; ?>
			</div>
			<div class="ms-panel">
				<h3 class="ms-panel__title">Sản phẩm bán chạy</h3>
				<?php foreach ($hot as $p): ?>
					<a class="ms-side-news" href="<?php echo e($p['alias']); ?>">
						<img src="<?php echo e(product_img($p['avatar'])); ?>" alt="" style="object-fit:contain">
						<span><strong><?php echo e($p['name']); ?></strong><small style="color:var(--red);font-weight:800"><?php echo money($p['final_price']); ?></small></span>
					</a>
				<?php endforeach; ?>
			</div>
		</aside>
	</div>
</section>
