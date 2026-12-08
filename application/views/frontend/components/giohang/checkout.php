<?php
/** @var array $sum @var array|null $customer @var array $provinces @var array $districts @var array $vouchers */
$c = $customer ?: array();
$val = function ($field, $key) use ($c) { return set_value($field, isset($c[$key]) ? $c[$key] : ''); };
$coupon = $sum['coupon'];
$pay = set_value('payment_type', '1');
?>
<section class="ms-checkout">
	<div class="container">
		<?php $this->load->view('frontend/components/giohang/_steps', array('step' => 2)); ?>

		<?php if (validation_errors()): ?>
			<div class="ms-alert ms-alert--danger"><i class="fa fa-exclamation-circle"></i> Vui lòng kiểm tra lại các thông tin được đánh dấu bên dưới.</div>
		<?php endif; ?>

		<form method="post" action="thanh-toan" class="ms-checkout__layout" id="checkout-form" novalidate>
			<div class="ms-checkout__main">
				<?php if ( ! $customer): ?>
					<div class="ms-alert ms-alert--info"><i class="fa fa-user-circle"></i> Đã có tài khoản? <a href="dang-nhap"><strong>Đăng nhập</strong></a> để theo dõi đơn hàng dễ dàng hơn. Bạn vẫn có thể đặt hàng không cần tài khoản.</div>
				<?php endif; ?>

				<div class="ms-panel">
					<h3 class="ms-panel__title"><span class="ms-num">1</span> Thông tin nhận hàng</h3>
					<div class="ms-form-grid">
						<div class="ms-field">
							<label>Họ và tên <b>*</b></label>
							<input type="text" name="fullname" class="form-control" value="<?php echo e($val('fullname', 'fullname')); ?>" placeholder="Nguyễn Văn A">
							<?php echo form_error('fullname', '<small class="ms-err">', '</small>'); ?>
						</div>
						<div class="ms-field">
							<label>Số điện thoại <b>*</b></label>
							<input type="tel" name="phone" class="form-control" value="<?php echo e($val('phone', 'phone')); ?>" placeholder="09xx xxx xxx">
							<?php echo form_error('phone', '<small class="ms-err">', '</small>'); ?>
						</div>
						<div class="ms-field ms-field--full">
							<label>Email nhận thông tin đơn hàng <b>*</b></label>
							<input type="email" name="email" class="form-control" value="<?php echo e($val('email', 'email')); ?>" placeholder="email@example.com">
							<?php echo form_error('email', '<small class="ms-err">', '</small>'); ?>
						</div>
						<div class="ms-field">
							<label>Tỉnh / Thành phố <b>*</b></label>
							<select name="province" id="province" class="form-control">
								<option value="">— Chọn tỉnh / thành —</option>
								<?php foreach ($provinces as $p): ?>
									<option value="<?php echo (int) $p['id']; ?>" <?php echo set_select('province', $p['id']); ?>><?php echo e($p['name']); ?></option>
								<?php endforeach; ?>
							</select>
							<?php echo form_error('province', '<small class="ms-err">', '</small>'); ?>
						</div>
						<div class="ms-field">
							<label>Quận / Huyện <b>*</b></label>
							<select name="district" id="district" class="form-control">
								<option value="">— Chọn quận / huyện —</option>
								<?php foreach ($districts as $d): ?>
									<option value="<?php echo (int) $d['id']; ?>" <?php echo set_select('district', $d['id']); ?>><?php echo e($d['name']); ?></option>
								<?php endforeach; ?>
							</select>
							<?php echo form_error('district', '<small class="ms-err">', '</small>'); ?>
						</div>
						<div class="ms-field ms-field--full">
							<label>Địa chỉ cụ thể <b>*</b></label>
							<input type="text" name="address" class="form-control" value="<?php echo e($val('address', 'address')); ?>" placeholder="Số nhà, tên đường, phường / xã">
							<?php echo form_error('address', '<small class="ms-err">', '</small>'); ?>
						</div>
						<div class="ms-field ms-field--full">
							<label>Ghi chú cho đơn hàng</label>
							<textarea name="note" class="form-control" rows="2" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao..."><?php echo e(set_value('note')); ?></textarea>
						</div>
					</div>
				</div>

				<div class="ms-panel">
					<h3 class="ms-panel__title"><span class="ms-num">2</span> Phương thức thanh toán</h3>
					<div class="ms-paymethods">
						<label class="ms-paymethod">
							<input type="radio" name="payment_type" value="1" <?php echo $pay == '1' ? 'checked' : ''; ?>>
							<span class="ms-paymethod__box">
								<span class="ms-paymethod__logo vnpay"><b>VN</b><i>PAY</i></span>
								<span><strong>Thanh toán online qua VNPAY</strong><small>ATM nội địa · Visa / Master · Quét mã QR. Đơn hàng được xác nhận ngay sau khi thanh toán.</small></span>
							</span>
						</label>
						<div class="ms-paymethod__extra" data-for="1">
							<label>Hình thức trên VNPAY</label>
							<div class="ms-chips-select">
								<label class="ms-chip-radio"><input type="radio" name="bank_code" value="" checked><span>Chọn tại VNPAY</span></label>
								<label class="ms-chip-radio"><input type="radio" name="bank_code" value="VNBANK"><span>Thẻ ATM / Tài khoản</span></label>
								<label class="ms-chip-radio"><input type="radio" name="bank_code" value="INTCARD"><span>Thẻ quốc tế</span></label>
								<label class="ms-chip-radio"><input type="radio" name="bank_code" value="VNPAYQR"><span>QR Code</span></label>
							</div>
							<div class="ms-testcard">
								<strong><i class="fa fa-flask"></i> Thẻ test môi trường Sandbox</strong>
								<div>Ngân hàng: <b>NCB</b> · Số thẻ: <b>9704198526191432198</b></div>
								<div>Chủ thẻ: <b>NGUYEN VAN A</b> · Ngày phát hành: <b>07/15</b> · OTP: <b>123456</b></div>
							</div>
						</div>
						<label class="ms-paymethod">
							<input type="radio" name="payment_type" value="2" <?php echo $pay == '2' ? 'checked' : ''; ?>>
							<span class="ms-paymethod__box">
								<span class="ms-paymethod__logo cod"><i class="fa fa-money"></i></span>
								<span><strong>Thanh toán khi nhận hàng (COD)</strong><small>Kiểm tra hàng rồi mới thanh toán bằng tiền mặt cho nhân viên giao hàng.</small></span>
							</span>
						</label>
					</div>
				</div>
			</div>

			<aside class="ms-checkout__side">
				<div class="ms-panel ms-summary">
					<h3>Đơn hàng (<?php echo (int) $sum['qty']; ?> sản phẩm) <a href="gio-hang" class="ms-link pull-right">Sửa</a></h3>
					<div class="ms-mini-items">
						<?php foreach ($sum['items'] as $it): ?>
							<div class="ms-mini-item">
								<span class="ms-mini-item__img"><img src="<?php echo e($it['image']); ?>" alt=""><b><?php echo $it['qty']; ?></b></span>
								<span class="ms-mini-item__name"><?php echo e($it['name']); ?><?php if ($it['not_enough']): ?><br><small class="text-danger">Vượt tồn kho</small><?php endif; ?></span>
								<strong><?php echo money($it['line_total']); ?></strong>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="ms-coupon">
						<?php if ($coupon && $coupon['ok']): ?>
							<div class="ms-coupon__applied">
								<i class="fa fa-ticket"></i>
								<div><strong><?php echo e($coupon['voucher']['code']); ?></strong><small><?php echo voucher_label($coupon['voucher']); ?></small></div>
								<button type="button" class="ms-icon-btn" data-remove-coupon title="Bỏ mã"><i class="fa fa-times"></i></button>
							</div>
						<?php else: ?>
							<?php if ($coupon && ! $coupon['ok']): ?>
								<div class="ms-alert ms-alert--warning ms-small"><?php echo $coupon['message']; ?> <a href="javascript:;" data-remove-coupon>Bỏ mã</a></div>
							<?php endif; ?>
							<div id="coupon-box" class="ms-coupon__form">
								<input type="text" id="coupon-code" class="form-control" placeholder="Nhập mã giảm giá" onkeydown="if(event.keyCode===13){event.preventDefault();MS.applyCoupon(this.value);}">
								<button type="button" class="ms-btn ms-btn--dark" onclick="MS.applyCoupon($('#coupon-code').val())">Áp dụng</button>
							</div>
							<div id="coupon-msg" class="ms-small"></div>
							<?php if ($vouchers): ?>
								<div class="ms-voucher-list">
									<small class="ms-muted">Voucher dành cho bạn:</small>
									<?php foreach ($vouchers as $v): $ok = $sum['subtotal'] >= (int) $v['payment_limit']; ?>
										<div class="ms-voucher<?php echo $ok ? '' : ' is-disabled'; ?>">
											<div class="ms-voucher__left"><?php echo $v['type'] === 'percent' ? (int) $v['discount'].'%' : round($v['discount'] / 1000).'K'; ?></div>
											<div class="ms-voucher__body">
												<strong><?php echo e($v['code']); ?></strong>
												<small><?php echo voucher_label($v); ?><?php echo (int) $v['payment_limit'] > 0 ? ' · Đơn từ '.money($v['payment_limit']) : ''; ?></small>
												<small>HSD: <?php echo vn_date($v['expiration_date'], 'd/m/Y'); ?></small>
											</div>
											<button type="button" class="ms-btn ms-btn--sm" data-apply-coupon="<?php echo e($v['code']); ?>" <?php echo $ok ? '' : 'disabled'; ?>>Dùng</button>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					</div>

					<div class="ms-summary__row"><span>Tạm tính</span><strong><?php echo money($sum['subtotal']); ?></strong></div>
					<div class="ms-summary__row"><span>Phí vận chuyển</span><strong><?php echo $sum['shipping'] > 0 ? money($sum['shipping']) : '<span class="text-free">Miễn phí</span>'; ?></strong></div>
					<?php if ($sum['discount'] > 0): ?>
						<div class="ms-summary__row"><span>Voucher giảm giá</span><strong class="text-free">−<?php echo money($sum['discount']); ?></strong></div>
					<?php endif; ?>
					<div class="ms-summary__total"><span>Tổng thanh toán</span><strong><?php echo money($sum['total']); ?></strong></div>

					<button type="submit" class="ms-btn ms-btn--lg ms-btn--block" <?php echo $stock_problem ? 'disabled' : ''; ?> id="place-order-btn">
						<span data-label-1 <?php echo $pay == '1' ? '' : 'style="display:none"'; ?>><i class="fa fa-lock"></i> THANH TOÁN QUA VNPAY</span>
						<span data-label-2 <?php echo $pay == '2' ? '' : 'style="display:none"'; ?>><i class="fa fa-check"></i> ĐẶT HÀNG (COD)</span>
					</button>
					<?php if ($stock_problem): ?><p class="text-danger ms-small">Có sản phẩm vượt tồn kho, vui lòng <a href="gio-hang">cập nhật giỏ hàng</a>.</p><?php endif; ?>
					<p class="ms-muted ms-small text-center">Bằng việc đặt hàng, bạn đồng ý với điều khoản sử dụng và chính sách đổi trả của <?php echo e(shop_name()); ?>.</p>
				</div>
			</aside>
		</form>
	</div>
</section>
<script>
$(function () {
	function syncPay() {
		var v = $('input[name=payment_type]:checked').val();
		$('.ms-paymethod__extra').toggle(v === '1');
		$('[data-label-1]').toggle(v === '1');
		$('[data-label-2]').toggle(v === '2');
	}
	$('input[name=payment_type]').on('change', syncPay);
	syncPay();
	$('#checkout-form').on('submit', function () {
		$('#place-order-btn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Đang xử lý...');
	});
});
</script>
