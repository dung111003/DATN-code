<!DOCTYPE html>
<html lang="vi">
<head>
	<meta charset="utf-8">
	<base href="<?php echo base_url(); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Đăng nhập quản trị · <?php echo e(shop_name()); ?></title>
	<link rel="icon" type="image/png" href="public/images/iconu.png">
	<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/all.css">
	<style>
		* { box-sizing: border-box; }
		body { margin: 0; min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; font-family: 'Be Vietnam Pro', sans-serif; background: #f1f4f9; color: #0f172a; }
		.hero { background: linear-gradient(145deg, #ff3b4e, #d70018 55%, #7f0010); color: #fff; padding: 60px; display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden; }
		.hero:after { content: ''; position: absolute; width: 520px; height: 520px; border-radius: 50%; background: rgba(255,255,255,.07); right: -160px; bottom: -160px; }
		.hero .brand { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 22px; }
		.hero .brand img { height: 48px; background: #fff; border-radius: 12px; padding: 4px; }
		.hero h1 { font-size: 38px; line-height: 1.2; margin: 0 0 14px; font-weight: 800; }
		.hero p { color: #ffe4e6; font-size: 15px; max-width: 460px; line-height: 1.7; }
		.feats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; max-width: 480px; margin-top: 24px; position: relative; z-index: 1; }
		.feats div { background: rgba(255,255,255,.12); border-radius: 12px; padding: 12px 14px; font-size: 13px; font-weight: 600; }
		.feats i { margin-right: 6px; }
		.form-side { display: flex; align-items: center; justify-content: center; padding: 30px; }
		.card { width: 100%; max-width: 400px; background: #fff; border-radius: 20px; box-shadow: 0 20px 50px rgba(15,23,42,.1); padding: 36px; }
		.card h2 { margin: 0 0 6px; font-size: 24px; font-weight: 800; }
		.card p.sub { margin: 0 0 24px; color: #64748b; font-size: 14px; }
		label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; }
		.field { position: relative; margin-bottom: 16px; }
		.field i { position: absolute; left: 14px; top: 39px; color: #94a3b8; }
		input { width: 100%; height: 46px; border: 1px solid #dbe1ea; border-radius: 12px; padding: 0 14px 0 40px; font: inherit; font-size: 14px; outline: none; }
		input:focus { border-color: #d70018; box-shadow: 0 0 0 3px rgba(215,0,24,.1); }
		button { width: 100%; height: 48px; border: 0; border-radius: 12px; background: #d70018; color: #fff; font: inherit; font-weight: 700; font-size: 15px; cursor: pointer; margin-top: 6px; }
		button:hover { background: #b90015; }
		.err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 10px; padding: 10px 12px; font-size: 13px; margin-bottom: 16px; }
		.err p { margin: 0; }
		.back { display: block; text-align: center; margin-top: 18px; color: #64748b; font-size: 13px; text-decoration: none; }
		@media (max-width: 860px) { body { grid-template-columns: 1fr; } .hero { display: none; } }
	</style>
</head>
<body>
	<div class="hero">
		<div class="brand"><img src="public/images/loho3.png" alt=""> <?php echo e(shop_name()); ?></div>
		<div style="position:relative;z-index:1">
			<h1>Hệ thống quản trị<br>bán hàng</h1>
			<p>Quản lý đơn hàng Ship COD & thanh toán online VNPAY, sản phẩm, voucher, khách hàng và theo dõi báo cáo kinh doanh trực quan.</p>
			<div class="feats">
				<div><i class="fa fa-chart-line"></i> Dashboard trực quan</div>
				<div><i class="fa fa-file-excel"></i> Báo cáo Excel / PDF</div>
				<div><i class="fa fa-credit-card"></i> Thanh toán VNPAY</div>
				<div><i class="fa fa-ticket-alt"></i> Voucher % & tiền</div>
			</div>
		</div>
		<small style="color:#fecdd3;position:relative;z-index:1">© <?php echo date('Y'); ?> <?php echo e(shop_name()); ?> · <?php echo e(env('SHOP_ADDRESS')); ?></small>
	</div>
	<div class="form-side">
		<form class="card" method="post" action="admin/user/login">
			<h2>Đăng nhập</h2>
			<p class="sub">Dành cho quản trị viên và nhân viên cửa hàng</p>
			<?php if ( ! empty($error)): ?><div class="err"><i class="fa fa-exclamation-circle"></i> <?php echo e($error); ?></div><?php endif; ?>
			<?php if (validation_errors()): ?><div class="err"><?php echo validation_errors(); ?></div><?php endif; ?>
			<div class="field"><label>Tên đăng nhập</label><i class="fa fa-user"></i><input type="text" name="username" value="<?php echo e(set_value('username')); ?>" autofocus></div>
			<div class="field"><label>Mật khẩu</label><i class="fa fa-lock"></i><input type="password" name="password"></div>
			<button type="submit"><i class="fa fa-sign-in-alt"></i> Đăng nhập</button>
			<a class="back" href="<?php echo base_url(); ?>">← Về trang cửa hàng</a>
		</form>
	</div>
</body>
</html>
