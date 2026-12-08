<!DOCTYPE html>
<html lang="vi">
<head>
	<meta charset="utf-8">
	<base href="<?php echo base_url(); ?>">
	<title>Báo cáo kinh doanh <?php echo date('d/m/Y', strtotime($r['from'])); ?> - <?php echo date('d/m/Y', strtotime($r['to'])); ?></title>
	<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/all.css">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/v4-shims.css">
	<link rel="stylesheet" href="public/css/admin.css?v=<?php echo @filemtime(FCPATH.'public/css/admin.css'); ?>">
	<script src="public/js/vendor/chart.umd.min.js"></script>
	<style>
		@page { size: A4 landscape; margin: 10mm; }
		body.adm { background: #e5e7eb; margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
		.sheet { max-width: 1180px; margin: 20px auto; background: #f1f4f9; padding: 26px; box-shadow: 0 10px 40px rgba(0,0,0,.15); }
		.rep-head { display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #ff3b4e, #d70018 60%, #9e0012); color: #fff; border-radius: 16px; padding: 20px 24px; margin-bottom: 16px; }
		.rep-head h1 { margin: 0; font-size: 24px; font-weight: 800; }
		.rep-head p { margin: 4px 0 0; color: #ffe4e6; font-size: 12.5px; }
		.rep-head img { height: 54px; background: #fff; border-radius: 12px; padding: 4px; }
		.bar { position: sticky; top: 0; z-index: 9; background: #0f172a; padding: 10px; text-align: center; }
		.bar button { background: #d70018; color: #fff; border: 0; border-radius: 8px; padding: 9px 20px; font: inherit; font-weight: 700; cursor: pointer; }
		.adm-card, .adm-kpi { break-inside: avoid; }
		.sign { display: grid; grid-template-columns: 1fr 1fr; text-align: center; margin-top: 26px; font-size: 13px; }
		.sign i { color: #64748b; font-size: 11.5px; } .sign .n { margin-top: 56px; font-weight: 700; }
		@media print { body.adm { background: #fff; } .bar { display: none; } .sheet { margin: 0; box-shadow: none; padding: 0; max-width: none; background: #fff; } .adm-card, .adm-kpi { box-shadow: none; border: 1px solid #e5e9f0; } }
	</style>
</head>
<body class="adm">
<div class="bar"><button onclick="window.print()">🖨 In báo cáo / Lưu PDF</button></div>
<div class="sheet">
	<div class="rep-head">
		<div>
			<h1>BÁO CÁO KẾT QUẢ KINH DOANH</h1>
			<p><?php echo e(shop_name()); ?> · <?php echo e(env('SHOP_ADDRESS')); ?> · Hotline <?php echo e(env('SHOP_HOTLINE')); ?></p>
			<p>Kỳ báo cáo: <b><?php echo date('d/m/Y', strtotime($r['from'])); ?> – <?php echo date('d/m/Y', strtotime($r['to'])); ?></b> (<?php echo $r['days']; ?> ngày) · Lập lúc <?php echo date('H:i d/m/Y'); ?> bởi <?php echo e($user['fullname']); ?></p>
		</div>
		<img src="public/images/loho3.png" alt="">
	</div>
	<?php $print = TRUE; include __DIR__.'/_body.php'; ?>
	<div class="sign">
		<div><b>Người lập báo cáo</b><br><i>(Ký, ghi rõ họ tên)</i><div class="n"><?php echo e($user['fullname']); ?></div></div>
		<div><b>Quản lý cửa hàng</b><br><i>(Ký, đóng dấu)</i><div class="n">&nbsp;</div></div>
	</div>
</div>
</body>
</html>
