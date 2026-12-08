<?php
/** @var array $order @var array $items @var string $address @var array $payments */
$isVnpay = (int) $order['payment_type'] === 1;
$paid = (int) $order['payment_status'] === 1;
$cancelled = in_array((int) $order['status'], array(3, 4));
$lastPay = $payments ? $payments[0] : NULL;

if ($cancelled) {
	$state = array('cancel', 'fa-times', 'Đơn hàng đã bị hủy', 'Đơn hàng #'.$order['orderCode'].' đã được hủy.');
} elseif ($isVnpay && $paid) {
	$state = array('success', 'fa-check', 'Thanh toán thành công!', 'Cảm ơn bạn! Đơn hàng đã được thanh toán qua VNPAY và xác nhận. Email xác nhận đã được gửi tới <strong>'.e($order['email']).'</strong>.');
} elseif ($isVnpay && (int) $order['payment_status'] === 2) {
	$state = array('fail', 'fa-exclamation', 'Thanh toán chưa thành công', ($vnp_message ? e($vnp_message).'. ' : '').'Đơn hàng của bạn vẫn được giữ lại, bạn có thể thanh toán lại ngay bây giờ.');
} elseif ($isVnpay) {
	$state = array('pending', 'fa-clock-o', 'Đơn hàng đang chờ thanh toán', 'Đơn hàng chỉ được xác nhận sau khi thanh toán VNPAY thành công.');
} else {
	$state = array('success', 'fa-check', 'Đặt hàng thành công!', 'Cảm ơn bạn đã mua sắm tại '.e(shop_name()).'. Thông tin đơn hàng đã được gửi tới <strong>'.e($order['email']).'</strong>. Bạn sẽ thanh toán khi nhận hàng.');
}
$canPay = $isVnpay && ! $paid && (int) $order['status'] === 0;
?>
<section class="ms-result">
	<div class="container">
		<?php $this->load->view('frontend/components/giohang/_steps', array('step' => ($paid || ! $isVnpay) && ! $cancelled ? 4 : 3)); ?>

		<div class="ms-panel ms-result__hero ms-result__hero--<?php echo $state[0]; ?>">
			<div class="ms-result__icon"><i class="fa <?php echo $state[1]; ?>"></i></div>
			<h1><?php echo $state[2]; ?></h1>
			<p><?php echo $state[3]; ?></p>
			<div class="ms-result__code">Mã đơn hàng: <strong>#<?php echo e($order['orderCode']); ?></strong></div>
			<div class="ms-result__actions">
				<?php if ($canPay): ?>
					<a href="thanh-toan/vnpay/<?php echo e($order['orderCode']); ?>" class="ms-btn ms-btn--lg"><i class="fa fa-credit-card"></i> Thanh toán lại qua VNPAY</a>
				<?php endif; ?>
				<?php if ($this->session->userdata('sessionKhachHang')): ?>
					<a href="account/orders/<?php echo (int) $order['id']; ?>" class="ms-btn ms-btn--outline ms-btn--lg">Xem đơn hàng của tôi</a>
				<?php endif; ?>
				<a href="san-pham" class="ms-btn ms-btn--ghost ms-btn--lg">Tiếp tục mua sắm</a>
			</div>
		</div>

		<div class="ms-result__grid">
			<div class="ms-panel">
				<h3 class="ms-panel__title">Sản phẩm đã đặt</h3>
				<?php foreach ($items as $it): ?>
					<div class="ms-mini-item">
						<span class="ms-mini-item__img"><img src="<?php echo e(product_img($it['avatar'])); ?>" alt=""><b><?php echo (int) $it['qty']; ?></b></span>
						<span class="ms-mini-item__name"><?php echo e($it['name']); ?><br><small class="ms-muted"><?php echo money($it['unit_price']); ?> × <?php echo (int) $it['qty']; ?></small></span>
						<strong><?php echo money($it['unit_price'] * $it['qty']); ?></strong>
					</div>
				<?php endforeach; ?>
				<div class="ms-summary__row"><span>Tạm tính</span><strong><?php echo money($order['subtotal']); ?></strong></div>
				<div class="ms-summary__row"><span>Phí vận chuyển</span><strong><?php echo (int) $order['price_ship'] > 0 ? money($order['price_ship']) : '<span class="text-free">Miễn phí</span>'; ?></strong></div>
				<?php if ((int) $order['coupon'] > 0): ?>
					<div class="ms-summary__row"><span>Voucher <?php echo $order['coupon_code'] ? '<span class="ms-code">'.e($order['coupon_code']).'</span>' : ''; ?></span><strong class="text-free">−<?php echo money($order['coupon']); ?></strong></div>
				<?php endif; ?>
				<div class="ms-summary__total"><span>Tổng thanh toán</span><strong><?php echo money($order['money']); ?></strong></div>
			</div>
			<div class="ms-panel">
				<h3 class="ms-panel__title">Thông tin đơn hàng</h3>
				<dl class="ms-dl">
					<dt>Ngày đặt</dt><dd><?php echo vn_date($order['orderdate']); ?></dd>
					<dt>Trạng thái</dt><dd><?php echo order_status_badge($order['status']); ?></dd>
					<dt>Thanh toán</dt><dd><?php echo payment_method($order['payment_type']); ?> · <?php echo payment_status_badge($order['payment_status']); ?></dd>
					<?php if ($lastPay && (int) $lastPay['status'] === 1): ?>
						<dt>Mã GD VNPAY</dt><dd><?php echo e($lastPay['transaction_no']); ?> (<?php echo e($lastPay['bank_code']); ?>)</dd>
					<?php endif; ?>
					<dt>Người nhận</dt><dd><strong><?php echo e($order['fullname']); ?></strong> · <?php echo e($order['phone']); ?></dd>
					<dt>Email</dt><dd><?php echo e($order['email']); ?></dd>
					<dt>Địa chỉ</dt><dd><?php echo e($address); ?></dd>
					<?php if ($order['note']): ?><dt>Ghi chú</dt><dd><?php echo e($order['note']); ?></dd><?php endif; ?>
				</dl>
				<button type="button" class="ms-btn ms-btn--ghost" onclick="window.print()"><i class="fa fa-print"></i> In đơn hàng</button>
			</div>
		</div>
	</div>
</section>
