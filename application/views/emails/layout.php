<?php defined('BASEPATH') OR exit('No direct script access allowed');
$logo = isset($cid['logo']) ? $cid['logo'] : base_url('public/images/loho3.png');
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<title><?php echo e($subject); ?></title>
<style>
	@media only screen and (max-width: 620px) {
		.container { width: 100% !important; }
		.px { padding-left: 18px !important; padding-right: 18px !important; }
		.stack { display: block !important; width: 100% !important; }
		.hide-sm { display: none !important; }
	}
</style>
</head>
<body style="margin:0;padding:0;background:#eef1f6;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;-webkit-font-smoothing:antialiased;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eef1f6;">
	<tr>
		<td align="center" style="padding:28px 12px;">
			<table role="presentation" class="container" width="640" cellpadding="0" cellspacing="0" border="0" style="width:640px;max-width:640px;">
				<!-- Header -->
				<tr>
					<td style="background:#d70018;background-image:linear-gradient(135deg,#ff2a3d 0%,#d70018 55%,#9e0012 100%);border-radius:18px 18px 0 0;padding:26px 32px;" class="px">
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
							<tr>
								<td valign="middle" width="64">
									<div style="width:56px;height:56px;border-radius:14px;background:#ffffff;text-align:center;line-height:56px;">
										<img src="<?php echo $logo; ?>" width="44" height="44" alt="<?php echo e(shop_name()); ?>" style="display:inline-block;vertical-align:middle;border:0;">
									</div>
								</td>
								<td valign="middle" style="padding-left:14px;">
									<div style="font-size:22px;font-weight:800;color:#ffffff;letter-spacing:.3px;"><?php echo e(shop_name()); ?></div>
									<div style="font-size:13px;color:#ffe4e6;margin-top:2px;">Uy tín · Chất lượng · Nhanh chóng</div>
								</td>
								<td valign="middle" align="right" class="hide-sm" style="font-size:12px;color:#ffe4e6;">
									Hotline<br><strong style="font-size:15px;color:#ffffff;"><?php echo e(env('SHOP_HOTLINE', '')); ?></strong>
								</td>
							</tr>
						</table>
					</td>
				</tr>
				<!-- Body -->
				<tr>
					<td style="background:#ffffff;padding:0;">
						<?php echo $content; ?>
					</td>
				</tr>
				<!-- Footer -->
				<tr>
					<td style="background:#111827;border-radius:0 0 18px 18px;padding:24px 32px;color:#9ca3af;font-size:12.5px;line-height:1.7;" class="px">
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
							<tr>
								<td class="stack" valign="top" style="color:#9ca3af;">
									<div style="color:#ffffff;font-weight:700;font-size:14px;margin-bottom:4px;"><?php echo e(shop_name()); ?></div>
									<?php echo e(env('SHOP_ADDRESS', '')); ?><br>
									Email: <a href="mailto:<?php echo e(env('SHOP_EMAIL', '')); ?>" style="color:#fca5a5;text-decoration:none;"><?php echo e(env('SHOP_EMAIL', '')); ?></a> · Hotline: <?php echo e(env('SHOP_HOTLINE', '')); ?>
								</td>
								<td class="stack" valign="top" align="right" style="color:#9ca3af;">
									<a href="<?php echo base_url(); ?>" style="display:inline-block;margin-top:6px;padding:8px 16px;border:1px solid #374151;border-radius:999px;color:#ffffff;text-decoration:none;font-weight:600;">Ghé thăm cửa hàng →</a>
								</td>
							</tr>
						</table>
						<div style="border-top:1px solid #1f2937;margin-top:16px;padding-top:12px;font-size:11.5px;color:#6b7280;">
							Đây là email tự động, vui lòng không trả lời trực tiếp email này. © <?php echo date('Y'); ?> <?php echo e(shop_name()); ?>.
						</div>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
</body>
</html>
