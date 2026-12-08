<?php
$o = $order;
$paid = (int) $o['payment_status'] === 1;
$cancel = in_array((int) $o['status'], array(3, 4));
$okPay = NULL; foreach ($payments as $p) if ((int) $p['status'] === 1) { $okPay = $p; break; }
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<base href="<?php echo base_url(); ?>">
<title>Hóa đơn #<?php echo e($o['orderCode']); ?> - <?php echo e(shop_name()); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
	@page { size: A4; margin: 12mm; }
	* { box-sizing: border-box; }
	body { margin: 0; background: #e5e7eb; font-family: 'Be Vietnam Pro', Arial, sans-serif; color: #0f172a; font-size: 13px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
	.toolbar { position: sticky; top: 0; z-index: 5; background: #0f172a; color: #fff; padding: 10px 20px; display: flex; gap: 10px; align-items: center; justify-content: center; }
	.toolbar button, .toolbar a { border: 0; border-radius: 8px; padding: 9px 18px; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; }
	.toolbar .print { background: #d70018; color: #fff; } .toolbar .back { background: #334155; color: #fff; }
	.page { width: 210mm; min-height: 297mm; margin: 20px auto; background: #fff; padding: 14mm 14mm 12mm; position: relative; box-shadow: 0 10px 40px rgba(0,0,0,.15); overflow: hidden; }
	.page:before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 8px; background: linear-gradient(90deg, #ff3b4e, #d70018, #9e0012); }
	.head { display: flex; justify-content: space-between; gap: 20px; align-items: flex-start; }
	.brand { display: flex; gap: 12px; align-items: center; }
	.brand img { width: 62px; height: 62px; object-fit: contain; border: 1px solid #f1f5f9; border-radius: 14px; padding: 4px; }
	.brand h1 { margin: 0; font-size: 22px; color: #d70018; font-weight: 800; }
	.brand p { margin: 2px 0 0; color: #64748b; font-size: 11.5px; line-height: 1.6; }
	.inv-title { text-align: right; }
	.inv-title h2 { margin: 0; white-space: nowrap; font-size: 24px; letter-spacing: 1px; font-weight: 800; }
	.inv-title p { margin: 4px 0 0; color: #64748b; font-size: 12px; }
	.inv-title .no { display: inline-block; margin-top: 8px; background: #fff1f2; color: #d70018; font-weight: 800; padding: 4px 12px; border-radius: 8px; font-size: 14px; letter-spacing: .5px; }
	.parties { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 22px 0 18px; }
	.box { border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; }
	.box h4 { margin: 0 0 8px; font-size: 10.5px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; }
	.box div { line-height: 1.75; }
	.box b { font-size: 14px; }
	table.items { width: 100%; border-collapse: collapse; }
	table.items th { background: #0f172a; color: #fff; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; padding: 9px 10px; text-align: left; }
	table.items th:first-child { border-radius: 8px 0 0 8px; } table.items th:last-child { border-radius: 0 8px 8px 0; }
	table.items td { padding: 9px 10px; border-bottom: 1px solid #eef1f6; vertical-align: middle; }
	table.items tr:nth-child(even) td { background: #f8fafc; }
	.r { text-align: right; } .c { text-align: center; }
	.items .pname { display: flex; align-items: center; gap: 8px; }
	.items img { flex-shrink: 0; width: 36px; height: 36px; object-fit: contain; vertical-align: middle; margin-right: 8px; border: 1px solid #eef1f6; border-radius: 6px; }
	.sum { display: flex; justify-content: space-between; gap: 20px; margin-top: 16px; }
	.words { flex: 1; background: #f8fafc; border-radius: 12px; padding: 12px 14px; font-size: 12.5px; line-height: 1.7; }
	.totals { width: 300px; }
	.totals div { display: flex; justify-content: space-between; padding: 6px 0; }
	.totals .grand { border-top: 2px solid #0f172a; margin-top: 6px; padding-top: 10px; font-size: 17px; font-weight: 800; }
	.totals .grand span:last-child { color: #d70018; }
	.sign { position: relative; }
	.stamp { position: absolute; left: 50%; top: 44px; font-size: 19px !important; padding: 6px 14px !important; transform: translateX(-50%) rotate(-12deg); white-space: nowrap; background: rgba(255,255,255,.6); border: 4px solid; border-radius: 12px; padding: 8px 18px; font-size: 26px; font-weight: 800; letter-spacing: 3px; opacity: .5; }
	.stamp.paid { color: #16a34a; } .stamp.unpaid { color: #d97706; } .stamp.void { color: #dc2626; }
	.sign { display: grid; grid-template-columns: 1fr 1fr; text-align: center; margin-top: 34px; }
	.sign b { display: block; } .sign i { color: #64748b; font-size: 11.5px; } .sign .name { margin-top: 60px; font-weight: 700; }
	.foot { position: absolute; left: 14mm; right: 14mm; bottom: 10mm; border-top: 1px dashed #cbd5e1; padding-top: 8px; display: flex; justify-content: space-between; color: #94a3b8; font-size: 10.5px; }
	.tag { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
	.tag.green { background: #dcfce7; color: #15803d; } .tag.amber { background: #fef3c7; color: #b45309; } .tag.red { background: #fee2e2; color: #b91c1c; }
	@media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; box-shadow: none; width: auto; min-height: 0; padding: 0; } .page:before { display: none; } .foot { position: static; margin-top: 30px; } }
</style>
</head>
<body>
<div class="toolbar">
	<a class="back" href="admin/orders/detail/<?php echo (int) $o['id']; ?>">← Quay lại đơn hàng</a>
	<button class="print" onclick="window.print()">🖨 In hóa đơn / Lưu PDF</button>
</div>
<div class="page">
	<div class="head">
		<div class="brand">
			<img src="public/images/loho3.png" alt="">
			<div>
				<h1><?php echo e(shop_name()); ?></h1>
				<p><?php echo e(env('SHOP_ADDRESS')); ?><br>Hotline: <?php echo e(env('SHOP_HOTLINE')); ?> · Email: <?php echo e(env('SHOP_EMAIL')); ?></p>
			</div>
		</div>
		<div class="inv-title">
			<h2>HÓA ĐƠN BÁN HÀNG</h2>
			<p>Ngày lập: <?php echo date('d/m/Y H:i'); ?></p>
			<span class="no">Số: #<?php echo e($o['orderCode']); ?></span>
		</div>
	</div>

	<div class="parties">
		<div class="box">
			<h4>Thông tin khách hàng</h4>
			<div><b><?php echo e($o['fullname']); ?></b><br>Điện thoại: <?php echo e($o['phone']); ?><br>Email: <?php echo e($o['email']); ?><br>Địa chỉ: <?php echo e($address); ?></div>
		</div>
		<div class="box">
			<h4>Thông tin đơn hàng</h4>
			<div>
				Ngày đặt: <b style="font-size:13px"><?php echo vn_date($o['orderdate']); ?></b><br>
				Hình thức: <?php echo payment_method($o['payment_type']); ?><br>
				Thanh toán: <span class="tag <?php echo $paid ? 'green' : ($cancel ? 'red' : 'amber'); ?>"><?php echo payment_status($o['payment_status']); ?></span><?php echo $o['paid_at'] ? ' lúc '.vn_date($o['paid_at']) : ''; ?><br>
				<?php if ($okPay): ?>Mã GD VNPAY: <?php echo e($okPay['transaction_no']); ?> (<?php echo e($okPay['bank_code']); ?>)<br><?php endif; ?>
				Trạng thái: <?php echo e(order_stage($o)[0]); ?>
			</div>
		</div>
	</div>

	<table class="items">
		<thead><tr><th class="c" style="width:40px">STT</th><th>Sản phẩm</th><th class="c" style="width:60px">SL</th><th class="r" style="width:120px">Đơn giá</th><th class="r" style="width:130px">Thành tiền</th></tr></thead>
		<tbody>
		<?php foreach ($items as $i => $it): ?>
			<tr>
				<td class="c"><?php echo $i + 1; ?></td>
				<td><div class="pname"><img src="<?php echo e(product_img($it['avatar'])); ?>" alt=""><span><?php echo e($it['name']); ?></span></div></td>
				<td class="c"><?php echo (int) $it['qty']; ?></td>
				<td class="r"><?php echo money($it['unit_price']); ?></td>
				<td class="r"><b><?php echo money($it['unit_price'] * $it['qty']); ?></b></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<div class="sum">
		<div class="words">
			<b>Số tiền bằng chữ:</b><br><em><?php echo vn_number_words($o['money']); ?>.</em>
			<?php if ($o['note']): ?><br><br><b>Ghi chú:</b> <?php echo e($o['note']); ?><?php endif; ?>
			<br><br><span style="color:#64748b">Bảo hành 12 tháng chính hãng · 1 đổi 1 trong 30 ngày nếu lỗi nhà sản xuất. Vui lòng giữ hóa đơn để được hỗ trợ bảo hành.</span>
		</div>
		<div class="totals">
			<div><span>Tạm tính</span><span><?php echo money($o['subtotal']); ?></span></div>
			<div><span>Phí vận chuyển</span><span><?php echo (int) $o['price_ship'] ? money($o['price_ship']) : 'Miễn phí'; ?></span></div>
			<?php if ((int) $o['coupon'] > 0): ?><div><span>Voucher (<?php echo e($o['coupon_code']); ?>)</span><span>−<?php echo money($o['coupon']); ?></span></div><?php endif; ?>
			<div class="grand"><span>TỔNG CỘNG</span><span><?php echo money($o['money']); ?></span></div>
		</div>
	</div>

	<div class="sign">
		<div class="stamp <?php echo $cancel ? 'void' : ($paid ? 'paid' : 'unpaid'); ?>"><?php echo $cancel ? 'ĐÃ HỦY' : ($paid ? 'ĐÃ THANH TOÁN' : 'CHƯA THANH TOÁN'); ?></div>

		<div><b>Khách hàng</b><i>(Ký, ghi rõ họ tên)</i><div class="name"><?php echo e($o['fullname']); ?></div></div>
		<div><b>Người lập hóa đơn</b><i>(Ký, ghi rõ họ tên)</i><div class="name"><?php echo e($user['fullname']); ?></div></div>
	</div>

	<div class="foot"><span>Cảm ơn quý khách đã mua sắm tại <?php echo e(shop_name()); ?>!</span><span><?php echo e(base_url()); ?></span></div>
</div>
</body>
</html>
