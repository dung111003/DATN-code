<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td align="center" style="padding:36px 32px 8px;" class="px">
			<div style="font-size:44px;line-height:1;">🎁</div>
			<h1 style="margin:14px 0 6px;font-size:24px;color:#111827;">Chào mừng bạn đến với <?php echo e(shop_name()); ?>!</h1>
			<p style="margin:0 auto;font-size:14.5px;line-height:1.65;color:#4b5563;max-width:470px;">Xin chào <strong style="color:#111827;"><?php echo e($customer['fullname']); ?></strong>, tài khoản <strong><?php echo e($customer['username']); ?></strong> đã được tạo thành công. Cửa hàng gửi tặng bạn món quà thành viên mới:</p>
		</td>
	</tr>
	<tr>
		<td align="center" style="padding:20px 32px;" class="px">
			<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border:2px dashed #d70018;border-radius:16px;background:#fff5f6;">
				<tr>
					<td align="center" style="padding:20px 34px;">
						<div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#9ca3af;font-weight:700;">Mã giảm giá của bạn</div>
						<div style="font-size:28px;font-weight:800;letter-spacing:3px;color:#d70018;margin:6px 0;font-family:Consolas,Menlo,monospace;"><?php echo e($voucher['code']); ?></div>
						<div style="font-size:15px;font-weight:700;color:#111827;"><?php echo voucher_label($voucher); ?></div>
						<div style="font-size:12.5px;color:#6b7280;margin-top:4px;">Hạn sử dụng đến hết ngày <?php echo vn_date($voucher['expiration_date'], 'd/m/Y'); ?><?php if ((int) $voucher['payment_limit'] > 0) echo ' · Đơn từ '.money($voucher['payment_limit']); ?></div>
					</td>
				</tr>
			</table>
		</td>
	</tr>
	<tr>
		<td align="center" style="padding:6px 32px 34px;" class="px">
			<a href="<?php echo base_url('san-pham'); ?>" style="display:inline-block;background:#d70018;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 34px;border-radius:12px;">Mua sắm ngay</a>
			<p style="margin:16px 0 0;font-size:12.5px;color:#9ca3af;">Nhập mã ở bước thanh toán để được giảm giá.</p>
		</td>
	</tr>
</table>
