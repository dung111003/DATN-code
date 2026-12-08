<?php
$st = (int) $order['status'];
$paid = (int) $order['payment_status'] === 1;
$cancel = in_array($st, array(3, 4));
$steps = array(
	array('fa-file-text-o', 'Đặt hàng', TRUE),
	array('fa-credit-card', (int) $order['payment_type'] === 1 ? 'Thanh toán VNPAY' : 'Xác nhận', (int) $order['payment_type'] === 1 ? $paid : $st >= 1),
	array('fa-truck', 'Đang giao', in_array($st, array(1, 2))),
	array('fa-check', 'Hoàn tất', $st === 2),
);
$needPay = (int) $order['payment_type'] === 1 && ! $paid && $st === 0;
?>
<section class="container">
	<ol class="ms-breadcrumb">
		<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
		<li><a href="thong-tin-khach-hang">Tài khoản</a></li>
		<li class="active">Đơn hàng #<?php echo e($order['orderCode']); ?></li>
	</ol>
	<div class="ms-panel">
		<div class="ms-flex-between" style="flex-wrap:wrap">
			<h2 style="margin:0;font-size:20px">Đơn hàng <span style="color:var(--red)">#<?php echo e($order['orderCode']); ?></span></h2>
			<div><?php echo order_status_badge($st); ?> <?php echo payment_status_badge($order['payment_status']); ?></div>
		</div>
		<p class="ms-muted">Đặt lúc <?php echo vn_date($order['orderdate']); ?><?php echo $order['paid_at'] ? ' · Thanh toán lúc '.vn_date($order['paid_at']) : ''; ?></p>
		<?php if ($cancel): ?>
			<div class="ms-alert ms-alert--danger"><i class="fa fa-ban"></i> Đơn hàng đã bị hủy<?php echo (int) $order['payment_status'] === 3 ? ' — khoản thanh toán sẽ được hoàn lại trong 3-7 ngày làm việc.' : '.'; ?></div>
		<?php else: ?>
			<div class="ms-timeline">
				<?php foreach ($steps as $s): ?><div class="<?php echo $s[2] ? 'done' : ''; ?>"><span><i class="fa <?php echo $s[0]; ?>"></i></span><?php echo $s[1]; ?></div><?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="ms-flex-between" style="justify-content:flex-end;flex-wrap:wrap">
			<?php if ($needPay): ?><a class="ms-btn" href="thanh-toan/vnpay/<?php echo e($order['orderCode']); ?>"><i class="fa fa-credit-card"></i> Thanh toán qua VNPAY</a><?php endif; ?>
			<?php if ($st === 0): ?><a class="ms-btn ms-btn--ghost" href="account/orders/cancel/<?php echo (int) $order['id']; ?>" onclick="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?')"><i class="fa fa-times"></i> Hủy đơn hàng</a><?php endif; ?>
			<button type="button" class="ms-btn ms-btn--ghost" onclick="window.print()"><i class="fa fa-print"></i> In</button>
		</div>
	</div>
	<div class="ms-result__grid">
		<div class="ms-panel">
			<h3 class="ms-panel__title">Sản phẩm</h3>
			<?php foreach ($items as $it): ?>
				<div class="ms-mini-item">
					<span class="ms-mini-item__img"><img src="<?php echo e(product_img($it['avatar'])); ?>" alt=""><b><?php echo (int) $it['qty']; ?></b></span>
					<span class="ms-mini-item__name"><?php if ($it['alias']): ?><a href="<?php echo e($it['alias']); ?>"><?php echo e($it['name']); ?></a><?php else: echo e($it['name']); endif; ?><br><small class="ms-muted"><?php echo money($it['unit_price']); ?> × <?php echo (int) $it['qty']; ?></small></span>
					<strong><?php echo money($it['unit_price'] * $it['qty']); ?></strong>
				</div>
			<?php endforeach; ?>
			<div class="ms-summary__row"><span>Tạm tính</span><strong><?php echo money($order['subtotal']); ?></strong></div>
			<div class="ms-summary__row"><span>Phí vận chuyển</span><strong><?php echo (int) $order['price_ship'] ? money($order['price_ship']) : '<span class="text-free">Miễn phí</span>'; ?></strong></div>
			<?php if ((int) $order['coupon'] > 0): ?><div class="ms-summary__row"><span>Voucher <?php echo $order['coupon_code'] ? '<span class="ms-code">'.e($order['coupon_code']).'</span>' : ''; ?></span><strong class="text-free">−<?php echo money($order['coupon']); ?></strong></div><?php endif; ?>
			<div class="ms-summary__total"><span>Tổng cộng</span><strong><?php echo money($order['money']); ?></strong></div>
			<?php if ($st === 2): ?><p class="ms-muted ms-small"><i class="fa fa-star" style="color:#f59e0b"></i> Hãy nhấn vào tên sản phẩm để để lại đánh giá nhé!</p><?php endif; ?>
		</div>
		<div class="ms-panel">
			<h3 class="ms-panel__title">Giao hàng & thanh toán</h3>
			<dl class="ms-dl">
				<dt>Người nhận</dt><dd><strong><?php echo e($order['fullname']); ?></strong></dd>
				<dt>Điện thoại</dt><dd><?php echo e($order['phone']); ?></dd>
				<dt>Email</dt><dd><?php echo e($order['email']); ?></dd>
				<dt>Địa chỉ</dt><dd><?php echo e($address); ?></dd>
				<?php if ($order['note']): ?><dt>Ghi chú</dt><dd><?php echo e($order['note']); ?></dd><?php endif; ?>
				<dt>Phương thức</dt><dd><?php echo payment_method($order['payment_type']); ?></dd>
			</dl>
			<?php if ($payments): ?>
				<h4 style="font-size:14px">Lịch sử giao dịch VNPAY</h4>
				<?php foreach ($payments as $p): ?>
					<div class="ms-mini-item" style="font-size:12.5px">
						<span class="ms-mini-item__name"><?php echo e($p['txn_ref']); ?><br><small class="ms-muted"><?php echo vn_date($p['created_at']); ?><?php echo $p['bank_code'] ? ' · '.e($p['bank_code']) : ''; ?></small></span>
						<?php echo (int) $p['status'] === 1 ? '<span class="st-badge st-success">Thành công</span>' : ((int) $p['status'] === 2 ? '<span class="st-badge st-danger">Thất bại</span>' : '<span class="st-badge st-muted">Đang chờ</span>'); ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
</section>
