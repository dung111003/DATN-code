<?php $labels = array(1 => 'Giỏ hàng', 2 => 'Thông tin & thanh toán', 3 => 'Hoàn tất'); ?>
<div class="ms-steps">
	<?php foreach ($labels as $i => $lbl): ?>
		<div class="ms-steps__item<?php echo $i < $step ? ' done' : ($i == $step ? ' active' : ''); ?>">
			<span class="ms-steps__dot"><?php echo $i < $step ? '<i class="fa fa-check"></i>' : $i; ?></span>
			<span class="ms-steps__label"><?php echo $lbl; ?></span>
		</div>
		<?php if ($i < 3): ?><div class="ms-steps__line<?php echo $i < $step ? ' done' : ''; ?>"></div><?php endif; ?>
	<?php endforeach; ?>
</div>
