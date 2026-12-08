<?php
$tabs = array('' => 'Tất cả', '0' => 'Chờ duyệt', '1' => 'Đang giao', '2' => 'Đã giao', '3' => 'Đã hủy');
$curTab = $status === NULL ? '' : (string) $status;
?>
<section class="container">
	<ol class="ms-breadcrumb">
		<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
		<li class="active">Tài khoản của tôi</li>
	</ol>
	<div class="ms-account">
		<?php $this->load->view('frontend/components/thongtin/_sidebar'); ?>
		<div>
			<div class="ms-stats">
				<div class="ms-stat"><small>Tổng đơn hàng</small><strong><?php echo (int) $stats['total']; ?></strong></div>
				<div class="ms-stat"><small>Đang xử lý</small><strong style="color:var(--amber)"><?php echo (int) $stats['pending'] + (int) $stats['shipping']; ?></strong></div>
				<div class="ms-stat"><small>Đã nhận</small><strong style="color:var(--green)"><?php echo (int) $stats['done']; ?></strong></div>
				<div class="ms-stat"><small>Đã chi tiêu</small><strong style="color:var(--red)"><?php echo money($stats['spent']); ?></strong></div>
			</div>
			<div class="ms-panel">
				<h2 class="ms-panel__title">Đơn hàng của tôi</h2>
				<div class="ms-tabs">
					<?php foreach ($tabs as $k => $lbl): ?>
						<a class="<?php echo $curTab === (string) $k ? 'active' : ''; ?>" href="thong-tin-khach-hang<?php echo $k === '' ? '' : '?status='.$k; ?>"><?php echo $lbl; ?></a>
					<?php endforeach; ?>
				</div>
				<?php if (empty($orders)): ?>
					<div class="ms-empty" style="box-shadow:none">
						<div class="ms-empty__icon"><i class="fa fa-file-text-o"></i></div>
						<h3>Chưa có đơn hàng nào</h3>
						<a href="san-pham" class="ms-btn">Mua sắm ngay</a>
					</div>
				<?php endif; ?>
				<?php foreach ($orders as $o): $needPay = (int) $o['payment_type'] === 1 && (int) $o['payment_status'] !== 1 && (int) $o['status'] === 0; ?>
					<div class="ms-order-card">
						<div class="ms-order-card__head">
							<span><strong>#<?php echo e($o['orderCode']); ?></strong> <span class="ms-muted">· <?php echo vn_date($o['orderdate']); ?></span></span>
							<span><?php echo $needPay ? '<span class="st-badge st-warning"><i class="fa fa-credit-card"></i> Chờ thanh toán</span>' : order_status_badge($o['status']); ?> <?php echo payment_status_badge($o['payment_status']); ?></span>
						</div>
						<div class="ms-order-card__body">
							<?php foreach (array_slice($o['items'], 0, 3) as $it): ?>
								<div class="ms-mini-item">
									<span class="ms-mini-item__img"><img src="<?php echo e(product_img($it['avatar'])); ?>" alt=""><b><?php echo (int) $it['qty']; ?></b></span>
									<span class="ms-mini-item__name"><?php echo e($it['name']); ?></span>
									<strong><?php echo money($it['unit_price'] * $it['qty']); ?></strong>
								</div>
							<?php endforeach; ?>
							<?php if (count($o['items']) > 3): ?><p class="ms-muted ms-small" style="margin:6px 0 0">+ <?php echo count($o['items']) - 3; ?> sản phẩm khác</p><?php endif; ?>
						</div>
						<div class="ms-order-card__foot">
							<span class="total"><?php echo payment_method($o['payment_type']); ?> · Tổng: <strong><?php echo money($o['money']); ?></strong></span>
							<span class="btns">
								<?php if ($needPay): ?><a class="ms-btn ms-btn--sm" href="thanh-toan/vnpay/<?php echo e($o['orderCode']); ?>"><i class="fa fa-credit-card"></i> Thanh toán ngay</a><?php endif; ?>
								<a class="ms-btn ms-btn--sm ms-btn--ghost" href="account/orders/<?php echo (int) $o['id']; ?>">Xem chi tiết</a>
							</span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
