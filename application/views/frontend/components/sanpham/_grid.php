<?php if (empty($list)): ?>
	<div class="ms-empty">
		<img src="public/images/no-image.svg" alt="" width="96">
		<h3>Không tìm thấy sản phẩm phù hợp</h3>
		<p class="ms-muted">Hãy thử bỏ bớt bộ lọc hoặc tìm với từ khóa khác.</p>
		<a href="san-pham" class="ms-btn">Xem tất cả sản phẩm</a>
	</div>
<?php else: ?>
	<div class="ms-grid">
		<?php foreach ($list as $p) $this->load->view('frontend/modules/product_card', array('p' => $p)); ?>
	</div>
	<?php echo $pagination; ?>
<?php endif; ?>
