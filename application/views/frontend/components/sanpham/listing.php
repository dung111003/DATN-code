<?php
/** @var array $filters @var array $tree @var array $producers @var array|null $category */
$f = $filters;
$sorts = Mcatalog::sort_options();
$ranges = Mcatalog::price_ranges();
$curCatLink = $category ? $category['link'] : '';
$activeChips = array();
if ($f['q'] !== '') $activeChips[] = array('Từ khóa: '.$f['q'], query_url($base, array('q' => NULL, 'search' => NULL, 'page' => NULL)));
if ($f['price_min'] !== '' || $f['price_max'] !== '') {
	$lbl = ($f['price_min'] ? money($f['price_min']) : '0₫').' - '.($f['price_max'] ? money($f['price_max']) : '∞');
	$activeChips[] = array('Giá: '.$lbl, query_url($base, array('price' => NULL, 'price_min' => NULL, 'price_max' => NULL, 'page' => NULL)));
}
if ($f['sale']) $activeChips[] = array('Đang giảm giá', query_url($base, array('sale' => NULL, 'page' => NULL)));
if ($f['instock']) $activeChips[] = array('Còn hàng', query_url($base, array('instock' => NULL, 'page' => NULL)));
if ($f['rating']) $activeChips[] = array('Từ '.$f['rating'].' sao', query_url($base, array('rating' => NULL, 'page' => NULL)));
foreach ($producers as $pr) {
	if (in_array((int) $pr['id'], $f['producer'])) {
		$rest = array_values(array_diff($f['producer'], array((int) $pr['id'])));
		$activeChips[] = array('NCC: '.$pr['name'], query_url($base, array('producer' => $rest ?: NULL, 'page' => NULL)));
	}
}
$catUrl = function ($link) use ($base, $is_search) {
	if ($is_search) return query_url('tim-kiem', array('cat' => $link ?: NULL, 'page' => NULL));
	return query_url($link ? 'san-pham/'.$link : 'san-pham', array('page' => NULL, 'cat' => NULL));
};
?>
<section class="ms-listing">
	<div class="container">
		<ol class="ms-breadcrumb">
			<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
			<li><a href="san-pham">Sản phẩm</a></li>
			<?php if ( ! empty($parent)): ?><li><a href="san-pham/<?php echo e($parent['link']); ?>"><?php echo e($parent['name']); ?></a></li><?php endif; ?>
			<?php if ($category): ?><li class="active"><?php echo e($category['name']); ?></li><?php endif; ?>
			<?php if ($is_search): ?><li class="active">Tìm kiếm</li><?php endif; ?>
		</ol>

		<div class="ms-listing__head">
			<div>
				<h1><?php echo e($heading); ?></h1>
				<p class="ms-muted">Tìm thấy <strong><?php echo number_format($total); ?></strong> sản phẩm phù hợp</p>
			</div>
			<button type="button" class="ms-btn ms-btn--ghost visible-xs visible-sm" data-toggle-filter><i class="fa fa-sliders"></i> Bộ lọc</button>
		</div>

		<?php if ($category && empty($parent)):
			$node = isset($tree[$category['id']]) ? $tree[$category['id']] : NULL;
			if ($node && ! empty($node['children'])): ?>
			<div class="ms-subcats">
				<?php foreach ($node['children'] as $s): ?>
					<a href="san-pham/<?php echo e($s['link']); ?>"><?php echo e($s['name']); ?> <em><?php echo (int) $s['total']; ?></em></a>
				<?php endforeach; ?>
			</div>
		<?php endif; endif; ?>

		<div class="ms-listing__body">
			<!-- SIDEBAR FILTER -->
			<aside class="ms-filter">
				<form method="get" action="<?php echo e($base); ?>" id="filter-form">
					<?php if ($f['q'] !== ''): ?><input type="hidden" name="q" value="<?php echo e($f['q']); ?>"><?php endif; ?>
					<?php if ($is_search && $curCatLink): ?><input type="hidden" name="cat" value="<?php echo e($curCatLink); ?>"><?php endif; ?>
					<input type="hidden" name="sort" value="<?php echo e($f['sort']); ?>">
					<div class="ms-filter__head">
						<strong><i class="fa fa-sliders"></i> Bộ lọc tìm kiếm</strong>
						<button type="button" class="ms-filter__close visible-xs visible-sm" data-toggle-filter>&times;</button>
					</div>

					<div class="ms-filter__group">
						<h5>Danh mục</h5>
						<a class="ms-filter__cat <?php echo ! $category ? 'active' : ''; ?>" href="<?php echo e($catUrl('')); ?>">Tất cả danh mục</a>
						<?php foreach ($tree as $c): $open = $category && ($category['id'] == $c['id'] || $category['parentid'] == $c['id']); ?>
							<a class="ms-filter__cat <?php echo ($category && $category['id'] == $c['id']) ? 'active' : ''; ?>" href="<?php echo e($catUrl($c['link'])); ?>"><?php echo e($c['name']); ?> <em><?php echo (int) $c['total']; ?></em></a>
							<?php if ($open && ! empty($c['children'])): ?>
								<div class="ms-filter__sub">
									<?php foreach ($c['children'] as $s): ?>
										<a class="ms-filter__cat <?php echo ($category['id'] == $s['id']) ? 'active' : ''; ?>" href="<?php echo e($catUrl($s['link'])); ?>"><?php echo e($s['name']); ?> <em><?php echo (int) $s['total']; ?></em></a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>

					<div class="ms-filter__group">
						<h5>Khoảng giá</h5>
						<div class="ms-chips-select">
							<?php foreach ($ranges as $val => $lbl): ?>
								<label class="ms-chip-radio"><input type="radio" name="price" value="<?php echo $val; ?>" <?php echo (isset($f['price']) && $f['price'] === $val) ? 'checked' : ''; ?> onchange="this.form.price_min.value='';this.form.price_max.value='';this.form.submit()"><span><?php echo $lbl; ?></span></label>
							<?php endforeach; ?>
						</div>
						<div class="ms-price-inputs">
							<input type="text" inputmode="numeric" name="price_min" placeholder="Từ ₫" value="<?php echo ( ! isset($f['price']) && $f['price_min'] !== '') ? e($f['price_min']) : ''; ?>">
							<span>—</span>
							<input type="text" inputmode="numeric" name="price_max" placeholder="Đến ₫" value="<?php echo ( ! isset($f['price']) && $f['price_max'] !== '') ? e($f['price_max']) : ''; ?>">
						</div>
						<button type="submit" class="ms-btn ms-btn--sm ms-btn--block" onclick="$(this.form).find('[name=price]').prop('checked',false)">Áp dụng</button>
					</div>

					<div class="ms-filter__group">
						<h5>Tình trạng</h5>
						<label class="ms-check"><input type="checkbox" name="sale" value="1" <?php echo $f['sale'] ? 'checked' : ''; ?> onchange="this.form.submit()"><span>Đang giảm giá</span></label>
						<label class="ms-check"><input type="checkbox" name="instock" value="1" <?php echo $f['instock'] ? 'checked' : ''; ?> onchange="this.form.submit()"><span>Chỉ hiện hàng còn</span></label>
					</div>

					<div class="ms-filter__group">
						<h5>Đánh giá</h5>
						<?php for ($s = 5; $s >= 3; $s--): ?>
							<label class="ms-check ms-check--radio"><input type="radio" name="rating" value="<?php echo $s; ?>" <?php echo $f['rating'] == $s ? 'checked' : ''; ?> onchange="this.form.submit()">
								<span class="ms-stars"><?php for ($i = 1; $i <= 5; $i++) echo '<i class="fa fa-star'.($i <= $s ? '' : ' off').'"></i>'; ?> <?php echo $s < 5 ? 'trở lên' : ''; ?></span></label>
						<?php endfor; ?>
					</div>

					<?php if ($producers): ?>
					<div class="ms-filter__group">
						<h5>Nhà cung cấp</h5>
						<?php foreach ($producers as $pr): ?>
							<label class="ms-check"><input type="checkbox" name="producer[]" value="<?php echo (int) $pr['id']; ?>" <?php echo in_array((int) $pr['id'], $f['producer']) ? 'checked' : ''; ?> onchange="this.form.submit()"><span><?php echo e($pr['name']); ?> <em><?php echo (int) $pr['total']; ?></em></span></label>
						<?php endforeach; ?>
					</div>
					<?php endif; ?>

					<a href="<?php echo e($is_search ? query_url('tim-kiem', array(), array('q' => $f['q'])) : $base); ?>" class="ms-btn ms-btn--ghost ms-btn--block"><i class="fa fa-refresh"></i> Xóa bộ lọc</a>
				</form>
			</aside>
			<div class="ms-filter-backdrop" data-toggle-filter></div>

			<!-- RESULTS -->
			<div class="ms-results">
				<div class="ms-toolbar">
					<div class="ms-sorts">
						<span class="ms-muted hidden-xs">Sắp xếp:</span>
						<?php foreach ($sorts as $k => $lbl): ?>
							<a class="<?php echo $f['sort'] === $k ? 'active' : ''; ?>" href="<?php echo e(query_url($base, array('sort' => $k === 'newest' ? NULL : $k, 'page' => NULL))); ?>"><?php echo $lbl; ?></a>
						<?php endforeach; ?>
					</div>
				</div>
				<?php if ($activeChips): ?>
					<div class="ms-active-filters">
						<?php foreach ($activeChips as $chip): ?>
							<a href="<?php echo e($chip[1]); ?>" class="ms-chip"><?php echo e($chip[0]); ?> <i class="fa fa-times"></i></a>
						<?php endforeach; ?>
						<a href="<?php echo e($base); ?>" class="ms-chip ms-chip--clear">Xóa tất cả</a>
					</div>
				<?php endif; ?>

				<?php $this->load->view('frontend/components/sanpham/_grid'); ?>
			</div>
		</div>
	</div>
</section>
