<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr>
		<td align="center" style="padding:36px 32px 34px;" class="px">
			<div style="width:64px;height:64px;line-height:64px;border-radius:50%;background:#ffe4e6;font-size:28px;margin:0 auto;">🔒</div>
			<h1 style="margin:16px 0 6px;font-size:23px;color:#111827;">Đặt lại mật khẩu</h1>
			<p style="margin:0 auto 22px;font-size:14.5px;line-height:1.65;color:#4b5563;max-width:460px;">Xin chào <strong style="color:#111827;"><?php echo e($customer['fullname']); ?></strong>, chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Nhấn nút bên dưới để tạo mật khẩu mới. Liên kết có hiệu lực trong <strong>60 phút</strong>.</p>
			<a href="<?php echo e($link); ?>" style="display:inline-block;background:#d70018;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 34px;border-radius:12px;">Tạo mật khẩu mới</a>
			<p style="margin:22px auto 0;font-size:12.5px;color:#9ca3af;max-width:460px;line-height:1.6;">Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này — mật khẩu của bạn vẫn được giữ nguyên.</p>
		</td>
	</tr>
</table>
