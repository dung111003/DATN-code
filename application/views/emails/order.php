<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** @var array $order @var array $items @var string $type */
$heroes = array(
	'placed'    => array('#16a34a', '#dcfce7', '✓', 'Đặt hàng thành công!', 'Cảm ơn bạn đã tin tưởng mua sắm tại '.shop_name().'. Đơn hàng của bạn đã được tiếp nhận và đang chờ xác nhận. Bạn sẽ thanh toán khi nhận hàng (COD).'),
	'paid'      => array('#16a34a', '#dcfce7', '✓', 'Thanh toán thành công!', 'Chúng tôi đã nhận được thanh toán qua VNPAY cho đơn hàng của bạn. Đơn hàng sẽ sớm được đóng gói và giao đến bạn.'),
	'shipping'  => array('#2563eb', '#dbeafe', '🚚', 'Đơn hàng đang được giao', 'Đơn hàng của bạn đã được đóng gói và bàn giao cho đơn vị vận chuyển. Vui lòng để ý điện thoại để nhận hàng nhé!'),
	'delivered' => array('#16a34a', '#dcfce7', '🎉', 'Giao hàng thành công', 'Đơn hàng đã được giao thành công. Cảm ơn bạn đã mua sắm, hãy để lại đánh giá sản phẩm để giúp chúng tôi phục vụ tốt hơn!'),
	'cancelled' => array('#dc2626', '#fee2e2', '✕', 'Đơn hàng đã bị hủy', 'Đơn hàng của bạn đã được hủy. Nếu bạn đã thanh toán trực tuyến, khoản tiền sẽ được hoàn lại trong 3-7 ngày làm việc.'),
	'resend'    => array('#d70018', '#ffe4e6', '✉', 'Thông tin đơn hàng', 'Dưới đây là thông tin chi tiết đơn hàng của bạn tại '.shop_name().'.'),
);
$h = isset($heroes[$type]) ? $heroes[$type] : $heroes['resend'];
$paid = (int) $order['payment_status'] === 1;
$steps = array('Đặt hàng', 'Xác nhận', 'Đang giao', 'Hoàn tất');
$cur = array(0 => 1, 1 => 2, 2 => 3);
$curStep = isset($cur[(int) $order['status']]) ? $cur[(int) $order['status']] : -1;
if ((int) $order['status'] === 0 && $paid) $curStep = 1;
if ((int) $order['status'] === 0 && ! $paid) $curStep = 0;
?>
<!-- Hero -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td align="center" style="padding:34px 32px 10px;" class="px">
			<div style="width:64px;height:64px;line-height:64px;border-radius:50%;background:<?php echo $h[1]; ?>;color:<?php echo $h[0]; ?>;font-size:30px;font-weight:800;text-align:center;margin:0 auto;"><?php echo $h[2]; ?></div>
			<h1 style="margin:16px 0 6px;font-size:24px;line-height:1.3;color:#111827;"><?php echo $h[3]; ?></h1>
			<p style="margin:0 auto;font-size:14.5px;line-height:1.65;color:#4b5563;max-width:480px;">Xin chào <strong style="color:#111827;"><?php echo e($order['fullname']); ?></strong>, <?php echo $h[4]; ?></p>
		</td>
	</tr>
</table>

<?php if ($curStep >= 0): ?>
<!-- Tiến trình -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td style="padding:18px 32px 6px;" class="px">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
				<tr>
					<?php foreach ($steps as $i => $s): $done = $i <= $curStep; ?>
					<td align="center" width="25%" style="font-size:12px;color:<?php echo $done ? '#111827' : '#9ca3af'; ?>;font-weight:<?php echo $done ? '700' : '500'; ?>;">
						<div style="height:6px;border-radius:6px;background:<?php echo $done ? '#d70018' : '#e5e7eb'; ?>;margin:0 3px 8px;"></div>
						<?php echo $s; ?>
					</td>
					<?php endforeach; ?>
				</tr>
			</table>
		</td>
	</tr>
</table>
<?php endif; ?>

<!-- Thông tin đơn -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td style="padding:20px 32px 6px;" class="px">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f9fafb;border:1px solid #eef0f3;border-radius:14px;">
				<tr>
					<td class="stack" width="50%" valign="top" style="padding:16px 18px;font-size:13px;color:#6b7280;line-height:1.9;">
						<div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#9ca3af;font-weight:700;">Mã đơn hàng</div>
						<div style="font-size:20px;font-weight:800;color:#d70018;letter-spacing:.5px;">#<?php echo e($order['orderCode']); ?></div>
						Ngày đặt: <strong style="color:#111827;"><?php echo vn_date($order['orderdate']); ?></strong><br>
						Thanh toán: <strong style="color:#111827;"><?php echo payment_method($order['payment_type']); ?></strong><br>
						Trạng thái:
						<?php if ($paid): ?>
							<span style="display:inline-block;padding:2px 10px;border-radius:999px;background:#dcfce7;color:#15803d;font-weight:700;font-size:12px;">Đã thanh toán</span>
						<?php elseif ((int) $order['payment_status'] === 3): ?>
							<span style="display:inline-block;padding:2px 10px;border-radius:999px;background:#dbeafe;color:#1d4ed8;font-weight:700;font-size:12px;">Chờ hoàn tiền</span>
						<?php else: ?>
							<span style="display:inline-block;padding:2px 10px;border-radius:999px;background:#fef3c7;color:#b45309;font-weight:700;font-size:12px;">Thanh toán khi nhận hàng</span>
						<?php endif; ?>
					</td>
					<td class="stack" width="50%" valign="top" style="padding:16px 18px;font-size:13px;color:#6b7280;line-height:1.9;border-left:1px solid #eef0f3;">
						<div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#9ca3af;font-weight:700;">Giao đến</div>
						<strong style="color:#111827;font-size:14px;"><?php echo e($order['fullname']); ?></strong><br>
						📞 <?php echo e($order['phone']); ?><br>
						📍 <?php echo e($address); ?>
						<?php if ( ! empty($order['note'])): ?><br>📝 <em><?php echo e($order['note']); ?></em><?php endif; ?>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<!-- Sản phẩm -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td style="padding:18px 32px 0;" class="px">
			<div style="font-size:15px;font-weight:800;color:#111827;margin-bottom:10px;">Sản phẩm đã đặt (<?php echo count($items); ?>)</div>
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
				<?php foreach ($items as $k => $it): ?>
				<tr>
					<td width="72" valign="middle" style="padding:10px 0;border-bottom:1px solid #f1f2f4;">
						<?php if (isset($cid['p'.$k])): ?>
							<img src="<?php echo $cid['p'.$k]; ?>" width="60" height="60" alt="" style="display:block;width:60px;height:60px;object-fit:contain;border:1px solid #eef0f3;border-radius:10px;background:#fff;">
						<?php else: ?>
							<div style="width:60px;height:60px;border-radius:10px;background:#f3f4f6;"></div>
						<?php endif; ?>
					</td>
					<td valign="middle" style="padding:10px 10px;border-bottom:1px solid #f1f2f4;font-size:13.5px;color:#111827;line-height:1.45;">
						<strong><?php echo e($it['name']); ?></strong><br>
						<span style="color:#6b7280;font-size:12.5px;"><?php echo money($it['unit_price']); ?> × <?php echo (int) $it['qty']; ?></span>
					</td>
					<td valign="middle" align="right" style="padding:10px 0;border-bottom:1px solid #f1f2f4;font-size:14px;font-weight:700;color:#111827;white-space:nowrap;">
						<?php echo money($it['unit_price'] * $it['qty']); ?>
					</td>
				</tr>
				<?php endforeach; ?>
			</table>
		</td>
	</tr>
</table>

<!-- Tổng tiền -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td style="padding:8px 32px 0;" class="px">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13.5px;color:#4b5563;">
				<tr><td style="padding:6px 0;">Tạm tính</td><td align="right" style="padding:6px 0;color:#111827;"><?php echo money($order['subtotal']); ?></td></tr>
				<tr><td style="padding:6px 0;">Phí vận chuyển</td><td align="right" style="padding:6px 0;color:#111827;"><?php echo (int) $order['price_ship'] > 0 ? money($order['price_ship']) : '<span style="color:#16a34a;font-weight:700;">Miễn phí</span>'; ?></td></tr>
				<?php if ((int) $order['coupon'] > 0): ?>
				<tr><td style="padding:6px 0;">Voucher <?php if ($order['coupon_code']): ?><span style="display:inline-block;padding:1px 8px;border:1px dashed #d70018;border-radius:6px;color:#d70018;font-weight:700;font-size:12px;"><?php echo e($order['coupon_code']); ?></span><?php endif; ?></td><td align="right" style="padding:6px 0;color:#16a34a;font-weight:700;">−<?php echo money($order['coupon']); ?></td></tr>
				<?php endif; ?>
				<tr>
					<td style="padding:14px 0 6px;border-top:2px solid #111827;font-size:15px;font-weight:800;color:#111827;"><?php echo $paid ? 'Đã thanh toán' : 'Tổng cần thanh toán'; ?></td>
					<td align="right" style="padding:14px 0 6px;border-top:2px solid #111827;font-size:22px;font-weight:800;color:#d70018;"><?php echo money($order['money']); ?></td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<?php if ( ! empty($payment) && (int) $payment['status'] === 1): ?>
<!-- Giao dịch VNPAY -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td style="padding:16px 32px 0;" class="px">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #bfdbfe;background:#eff6ff;border-radius:12px;">
				<tr>
					<td style="padding:14px 16px;font-size:12.5px;color:#1e3a8a;line-height:1.8;">
						<strong style="font-size:13.5px;">💳 Thông tin giao dịch VNPAY</strong><br>
						Mã giao dịch VNPAY: <strong><?php echo e($payment['transaction_no']); ?></strong> · Ngân hàng: <strong><?php echo e($payment['bank_code']); ?></strong><br>
						Mã tham chiếu: <?php echo e($payment['txn_ref']); ?> · Thời gian: <?php echo vn_date($payment['pay_date'], 'H:i d/m/Y'); ?>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
<?php endif; ?>

<!-- CTA -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td align="center" style="padding:28px 32px 34px;" class="px">
			<a href="<?php echo e($track_url); ?>" style="display:inline-block;background:#d70018;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 34px;border-radius:12px;box-shadow:0 6px 16px rgba(215,0,24,.25);">Xem chi tiết đơn hàng</a>
			<p style="margin:16px 0 0;font-size:12.5px;color:#9ca3af;line-height:1.6;">Cần hỗ trợ? Gọi ngay <strong style="color:#4b5563;"><?php echo e(env('SHOP_HOTLINE', '')); ?></strong> (8:00 - 21:30, kể cả cuối tuần)</p>
		</td>
	</tr>
</table>
