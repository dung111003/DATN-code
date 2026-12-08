<?php
/** @var array $p sản phẩm (có thể thiếu một số trường) */
$price = product_price($p);
$orig = isset($p['price']) ? (int) $p['price'] : 0;
$sale = isset($p['sale']) ? (int) $p['sale'] : 0;
$stock = product_stock($p);
$rating = isset($p['avg_rating']) ? (float) $p['avg_rating'] : 0;
$reviews = isset($p['review_count']) ? (int) $p['review_count'] : 0;
$sold = isset($p['number_buy']) ? (int) $p['number_buy'] : 0;
$alias = isset($p['alias']) ? $p['alias'] : '';
?>
<div class="ms-card<?php echo $stock <= 0 ? ' is-out' : ''; ?>">
	<a class="ms-card__img" href="<?php echo e($alias); ?>" title="<?php echo e($p['name']); ?>">
		<img loading="lazy" src="<?php echo e(product_img(isset($p['avatar']) ? $p['avatar'] : '')); ?>" alt="<?php echo e($p['name']); ?>">
		<?php if ($sale > 0 && $price < $orig): ?><span class="ms-card__badge">-<?php echo $sale; ?>%</span><?php endif; ?>
		<?php if ($stock <= 0): ?><span class="ms-card__out">Hết hàng</span><?php endif; ?>
	</a>
	<div class="ms-card__body">
		<?php if ( ! empty($p['category_name'])): ?><div class="ms-card__cat"><?php echo e($p['category_name']); ?></div><?php endif; ?>
		<a class="ms-card__name" href="<?php echo e($alias); ?>"><?php echo e($p['name']); ?></a>
		<div class="ms-card__price">
			<strong><?php echo money($price); ?></strong>
			<?php if ($orig > $price): ?><del><?php echo money($orig); ?></del><?php endif; ?>
		</div>
		<div class="ms-card__meta">
			<?php if ($reviews > 0): ?>
				<span class="ms-stars-sm"><i class="fa fa-star"></i> <?php echo number_format($rating, 1); ?> <em>(<?php echo $reviews; ?>)</em></span>
			<?php else: ?>
				<span class="ms-muted">Chưa có đánh giá</span>
			<?php endif; ?>
			<?php if ($sold > 0): ?><span class="ms-muted">Đã bán <?php echo $sold >= 1000 ? round($sold / 1000, 1).'k' : $sold; ?></span><?php endif; ?>
		</div>
	</div>
	<?php if ($stock > 0 && ! empty($p['id'])): ?>
		<button type="button" class="ms-card__cart" data-add-cart="<?php echo (int) $p['id']; ?>" title="Thêm vào giỏ"><i class="fa fa-cart-plus"></i> <span>Thêm vào giỏ</span></button>
	<?php endif; ?>
</div>
