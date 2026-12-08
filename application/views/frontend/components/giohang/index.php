<?php
/** @var array $sum @var bool $stock_problem */
$items = $sum['items'];
$freeLeft = $sum['free_ship'] > 0 ? max(0, $sum['free_ship'] - $sum['subtotal']) : 0;
$freePct = $sum['free_ship'] > 0 ? min(100, round($sum['subtotal'] * 100 / $sum['free_ship'])) : 100;
?>
<section class="ms-cart">
	<div class="container">
		<?php $this->load->view('frontend/components/giohang/_steps', array('step' => 1)); ?>

		<?php if (empty($items)): ?>
			<div class="ms-empty ms-panel">
				<div class="ms-empty__icon"><i class="fa fa-shopping-bag"></i></div>
				<h3>Giỏ hàng của bạn đang trống</h3>
				<p class="ms-muted">Hãy khám phá hàng ngàn sản phẩm chính hãng với giá tốt nhất.</p>
				<a href="san-pham" class="ms-btn ms-btn--lg"><i class="fa fa-arrow-left"></i> Tiếp tục mua sắm</a>
			</div>
		<?php else: ?>
		<div class="ms-cart__layout">
			<div class="ms-panel ms-cart__list">
				<div class="ms-panel__title ms-flex-between">
					<h2>Giỏ hàng <span class="ms-muted">(<?php echo (int) $sum['qty']; ?> sản phẩm)</span></h2>
					<a href="san-pham" class="ms-link"><i class="fa fa-plus"></i> Mua thêm</a>
				</div>

				<div class="ms-freeship">
					<div data-freeship-msg <?php echo $freeLeft > 0 ? '' : 'style="display:none"'; ?>><i class="fa fa-truck"></i> Mua thêm <strong data-freeship-left><?php echo money($freeLeft); ?></strong> để được <strong>miễn phí vận chuyển</strong></div>
					<div data-freeship-ok <?php echo $freeLeft > 0 ? 'style="display:none"' : ''; ?>><i class="fa fa-check-circle"></i> Đơn hàng của bạn được <strong>miễn phí vận chuyển</strong>!</div>
					<div class="ms-progress"><i data-freeship-bar style="width:<?php echo $freePct; ?>%"></i></div>
				</div>

				<div class="ms-alert ms-alert--warning" data-stock-alert <?php echo $stock_problem ? '' : 'style="display:none"'; ?>>
					<i class="fa fa-exclamation-triangle"></i> Một số sản phẩm vượt quá số lượng tồn kho, vui lòng giảm số lượng để tiếp tục.
				</div>

				<div class="ms-cart-head hidden-xs">
					<span>Sản phẩm</span><span>Đơn giá</span><span>Số lượng</span><span>Thành tiền</span><span></span>
				</div>
				<?php foreach ($items as $it): ?>
					<div class="ms-cart-item<?php echo $it['not_enough'] ? ' is-warning' : ''; ?>" data-id="<?php echo $it['id']; ?>">
						<div class="ms-cart-item__product">
							<a href="<?php echo e($it['alias']); ?>" class="ms-cart-item__img"><img src="<?php echo e($it['image']); ?>" alt=""></a>
							<div>
								<a href="<?php echo e($it['alias']); ?>" class="ms-cart-item__name"><?php echo e($it['name']); ?></a>
								<div class="ms-cart-item__stock">
									<?php if ($it['stock'] <= 0): ?><span class="text-danger">Hết hàng</span>
									<?php else: ?>Còn <?php echo $it['stock']; ?> sản phẩm<?php endif; ?>
									<span class="ms-cart-item__warn text-danger"> · Vượt tồn kho</span>
								</div>
							</div>
						</div>
						<div class="ms-cart-item__price">
							<strong><?php echo money($it['price']); ?></strong>
							<?php if ($it['price_original'] > $it['price']): ?><del><?php echo money($it['price_original']); ?></del><?php endif; ?>
						</div>
						<div>
							<div class="ms-qty ms-qty--sm">
								<button type="button" data-step="down" aria-label="Giảm">−</button>
								<input type="number" value="<?php echo $it['qty']; ?>" min="1" max="<?php echo max(1, $it['stock']); ?>" data-cart-qty="<?php echo $it['id']; ?>">
								<button type="button" data-step="up" aria-label="Tăng">+</button>
							</div>
						</div>
						<div class="ms-cart-item__total" data-line-total><?php echo money($it['line_total']); ?></div>
						<div><button type="button" class="ms-icon-btn" data-cart-remove="<?php echo $it['id']; ?>" title="Xóa"><i class="fa fa-trash-o"></i></button></div>
					</div>
				<?php endforeach; ?>
			</div>

			<aside class="ms-panel ms-summary">
				<h3>Tóm tắt đơn hàng</h3>
				<div class="ms-summary__row"><span>Tạm tính</span><strong data-sum-subtotal><?php echo money($sum['subtotal']); ?></strong></div>
				<div class="ms-summary__row"><span>Phí vận chuyển</span><strong data-sum-shipping><?php echo $sum['shipping'] > 0 ? money($sum['shipping']) : '<span class="text-free">Miễn phí</span>'; ?></strong></div>
				<div class="ms-summary__row" data-sum-discount-row <?php echo $sum['discount'] > 0 ? '' : 'style="display:none"'; ?>><span>Giảm giá</span><strong class="text-free" data-sum-discount>−<?php echo money($sum['discount']); ?></strong></div>
				<div class="ms-summary__total"><span>Tổng cộng</span><strong data-sum-total><?php echo money($sum['total']); ?></strong></div>
				<p class="ms-muted ms-small">(Đã bao gồm VAT nếu có). Mã giảm giá có thể nhập ở bước thanh toán.</p>
				<a href="thanh-toan" class="ms-btn ms-btn--lg ms-btn--block<?php echo $stock_problem ? ' disabled' : ''; ?>" data-checkout-btn onclick="if($(this).hasClass('disabled')){MS.toast('Vui lòng điều chỉnh số lượng sản phẩm vượt tồn kho.','warning');return false;}">TIẾN HÀNH ĐẶT HÀNG <i class="fa fa-arrow-right"></i></a>
				<a href="san-pham" class="ms-btn ms-btn--ghost ms-btn--block"><i class="fa fa-arrow-left"></i> Tiếp tục mua sắm</a>
				<div class="ms-trust">
					<span><i class="fa fa-lock"></i> Thanh toán bảo mật</span>
					<span><i class="fa fa-refresh"></i> Đổi trả 30 ngày</span>
				</div>
			</aside>
		</div>
		<?php endif; ?>

		<?php if ( ! empty($suggest)): ?>
		<div class="ms-section">
			<div class="ms-section__head"><h2>Có thể bạn cũng thích</h2><a href="san-pham?sort=bestseller">Xem thêm <i class="fa fa-angle-right"></i></a></div>
			<div class="owl-carousel ms-owl">
				<?php foreach ($suggest as $p) $this->load->view('frontend/modules/product_card', array('p' => $p)); ?>
			</div>
		</div>
		<?php endif; ?>
	</div>
</section>
