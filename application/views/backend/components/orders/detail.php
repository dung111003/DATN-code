<?php
$o = $order;
$st = (int) $o['status'];
$online = (int) $o['payment_type'] === 1;
$paid = in_array((int) $o['payment_status'], array(1, 3, 4));
$cancel = in_array($st, array(3, 4));
if ($online) {
	$steps = array(array('fa-file-text-o', 'Đặt hàng', TRUE), array('fa-credit-card', 'Thanh toán online', $paid), array('fa-check-square-o', 'Xác nhận', $st >= 1 && ! $cancel), array('fa-truck', 'Đang giao', in_array($st, array(1, 2))), array('fa-flag-checkered', 'Hoàn tất', $st === 2));
} else {
	$steps = array(array('fa-file-text-o', 'Đặt hàng', TRUE), array('fa-check-square-o', 'Xác nhận', $st >= 1 && ! $cancel), array('fa-truck', 'Đang giao', in_array($st, array(1, 2))), array('fa-money', 'Giao & thu tiền', $st === 2), array('fa-flag-checkered', 'Hoàn tất', $st === 2));
}
$respMsg = function ($code) { $CI =& get_instance(); return $code ? $CI->vnpay->response_message($code) : ''; };
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Đơn hàng <span class="adm-code" style="font-size:22px">#<?php echo e($o['orderCode']); ?></span> <?php echo order_stage_badge($o); ?>
			<small>Đặt lúc <?php echo vn_date($o['orderdate'], 'H:i, d/m/Y'); ?> · <?php echo payment_method($o['payment_type']); ?><?php echo $o['updated_at'] ? ' · Cập nhật '.vn_date($o['updated_at']) : ''; ?></small></h1>
		<div class="breadcrumb">
			<a class="btn btn-sm btn-default" href="admin/orders"><i class="fa fa-arrow-left"></i> Danh sách</a>
			<a class="btn btn-sm btn-default" href="admin/orders/resend_email/<?php echo (int) $o['id']; ?>" onclick="return confirm('Gửi lại email thông tin đơn hàng cho khách?')"><i class="fa fa-envelope-o"></i> Gửi lại email</a>
			<a class="btn btn-sm btn-dark" href="admin/orders/invoice/<?php echo (int) $o['id']; ?>" target="_blank"><i class="fa fa-print"></i> In hóa đơn</a>
		</div>
	</section>
	<section class="content">
		<div class="adm-card" style="margin-bottom:16px">
			<?php if ($cancel): ?>
				<div class="adm-steps"><div class="done"><span><i class="fa fa-file-text-o"></i></span>Đặt hàng</div><div class="cancel"><span><i class="fa fa-ban"></i></span><?php echo order_status($st); ?></div>
					<?php if ((int) $o['payment_status'] >= 3): ?><div class="<?php echo (int) $o['payment_status'] === 4 ? 'done' : ''; ?>"><span><i class="fa fa-undo"></i></span><?php echo payment_status($o['payment_status']); ?></div><?php endif; ?>
				</div>
			<?php else: ?>
				<div class="adm-steps"><?php foreach ($steps as $s): ?><div class="<?php echo $s[2] ? 'done' : ''; ?>"><span><i class="fa <?php echo $s[0]; ?>"></i></span><?php echo $s[1]; ?></div><?php endforeach; ?></div>
			<?php endif; ?>
			<div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:16px">
				<?php foreach ($actions as $a): ?>
					<form method="post" action="admin/orders/update_status/<?php echo (int) $o['id']; ?>" onsubmit="return confirm(<?php echo e(json_encode($a['confirm'])); ?>)">
						<input type="hidden" name="status" value="<?php echo e($a['status']); ?>">
						<button class="btn <?php echo $a['class']; ?>" type="submit"><i class="fa <?php echo $a['icon']; ?>"></i> <?php echo $a['label']; ?></button>
					</form>
				<?php endforeach; ?>
				<?php if ( ! $actions): ?><span class="text-muted"><i class="fa fa-lock"></i> Đơn hàng đã kết thúc, không còn thao tác xử lý.</span><?php endif; ?>
				<?php if ($online && ! $paid && $st === 0): ?><span class="text-muted" style="align-self:center"><i class="fa fa-info-circle"></i> Đơn thanh toán online chỉ được xác nhận sau khi khách thanh toán thành công qua VNPAY.</span><?php endif; ?>
			</div>
		</div>

		<div class="adm-grid adm-grid--2-1">
			<div>
				<div class="adm-card" style="padding:0;margin-bottom:16px">
					<div class="adm-card__head" style="padding:18px 18px 0"><h3>Sản phẩm (<?php echo count($items); ?>)</h3></div>
					<table class="adm-table">
						<thead><tr><th class="stt">STT</th><th>Sản phẩm</th><th class="num">Đơn giá</th><th class="center">SL</th><th class="num">Thành tiền</th></tr></thead>
						<tbody>
						<?php foreach ($items as $i => $it): ?>
							<tr>
								<td class="stt"><?php echo $i + 1; ?></td>
								<td><div class="adm-user"><img class="adm-thumb" src="<?php echo e(product_img($it['avatar'])); ?>" alt=""><div><span class="adm-cell-main"><?php echo e($it['name']); ?></span><span class="adm-cell-sub">Mã SP: <span class="adm-id">SP<?php echo str_pad($it['productid'], 4, '0', STR_PAD_LEFT); ?></span></span></div></div></td>
								<td class="num"><?php echo money($it['unit_price']); ?></td>
								<td class="center"><?php echo (int) $it['qty']; ?></td>
								<td class="num adm-money"><?php echo money($it['unit_price'] * $it['qty']); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<div style="padding:14px 18px;border-top:1px solid #eef1f6">
						<dl class="adm-dl" style="grid-template-columns:1fr 160px;text-align:right">
							<dt>Tạm tính</dt><dd><?php echo money($o['subtotal']); ?></dd>
							<dt>Phí vận chuyển</dt><dd><?php echo (int) $o['price_ship'] ? money($o['price_ship']) : '<span class="text-green">Miễn phí</span>'; ?></dd>
							<?php if ((int) $o['coupon'] > 0): ?><dt>Voucher <span class="adm-code"><?php echo e($o['coupon_code']); ?></span></dt><dd style="color:#16a34a">−<?php echo money($o['coupon']); ?></dd><?php endif; ?>
							<dt style="font-size:15px;color:#0f172a;font-weight:800">Tổng thanh toán</dt><dd style="font-size:20px;font-weight:800;color:#d70018"><?php echo money($o['money']); ?></dd>
						</dl>
					</div>
				</div>

				<div class="adm-card">
					<div class="adm-card__head"><h3>Thanh toán<small><?php echo payment_method($o['payment_type']); ?></small></h3><?php echo payment_status_badge($o['payment_status']); ?></div>
					<?php if ( ! $online): ?>
						<p class="text-muted" style="margin:0"><i class="fa fa-truck"></i> Khách thanh toán tiền mặt khi nhận hàng. Đơn sẽ tự động ghi nhận <b>đã thanh toán</b> khi bạn xác nhận "Đã giao & thu tiền COD"<?php echo $o['paid_at'] ? ' — đã thu lúc <b>'.vn_date($o['paid_at']).'</b>' : ''; ?>.</p>
					<?php elseif (empty($payments)): ?>
						<p class="text-muted" style="margin:0">Khách chưa thực hiện thanh toán online.</p>
					<?php else: ?>
						<table class="adm-table">
							<thead><tr><th>Mã giao dịch</th><th>Thời gian</th><th>Ngân hàng</th><th>Mã GD VNPAY</th><th>Kết quả</th><th class="num">Số tiền</th></tr></thead>
							<tbody>
							<?php foreach ($payments as $p): ?>
								<tr>
									<td><span class="adm-id"><?php echo e($p['txn_ref']); ?></span></td>
									<td><?php echo vn_date($p['pay_date'] ?: $p['created_at']); ?></td>
									<td><?php echo e($p['bank_code'] ?: '—'); ?><?php echo $p['card_type'] ? ' <span class="adm-cell-sub" style="display:inline">· '.e($p['card_type']).'</span>' : ''; ?></td>
									<td><?php echo $p['transaction_no'] && $p['transaction_no'] !== '0' ? e($p['transaction_no']) : '—'; ?></td>
									<td><?php echo (int) $p['status'] === 1 ? '<span class="st-badge st-success">Thành công</span>' : ((int) $p['status'] === 2 ? '<span class="st-badge st-danger" title="'.e($respMsg($p['response_code'])).'">Thất bại ('.e($p['response_code']).')</span>' : '<span class="st-badge st-muted">Đang chờ</span>'); ?></td>
									<td class="num adm-money"><?php echo money($p['amount']); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</div>

			<div>
				<div class="adm-card" style="margin-bottom:16px">
					<div class="adm-card__head"><h3>Khách hàng</h3><?php if ($customer && $customer['username']): ?><span class="st-badge st-violet">Thành viên</span><?php else: ?><span class="st-badge st-muted">Khách vãng lai</span><?php endif; ?></div>
					<div class="adm-user" style="margin-bottom:12px"><span class="adm-avatar"><?php echo e(mb_strtoupper(mb_substr(trim($o['fullname']), 0, 1))); ?></span><div><span class="adm-cell-main"><?php echo e($o['fullname']); ?></span><span class="adm-cell-sub"><?php echo (int) $customer_stats['total']; ?> đơn · đã chi <?php echo money($customer_stats['spent']); ?></span></div></div>
					<dl class="adm-dl" style="grid-template-columns:90px 1fr">
						<dt>Điện thoại</dt><dd><a href="tel:<?php echo e($o['phone']); ?>"><?php echo e($o['phone']); ?></a></dd>
						<dt>Email</dt><dd><a href="mailto:<?php echo e($o['email']); ?>"><?php echo e($o['email']); ?></a></dd>
						<dt>Giao đến</dt><dd><?php echo e($address); ?></dd>
						<?php if ($o['note']): ?><dt>Ghi chú</dt><dd><em><?php echo e($o['note']); ?></em></dd><?php endif; ?>
					</dl>
					<?php if ($customer): ?><a class="btn btn-soft btn-sm" style="margin-top:12px" href="admin/orders?customer=<?php echo (int) $customer['id']; ?>"><i class="fa fa-list"></i> Các đơn của khách này</a><?php endif; ?>
				</div>
				<div class="adm-card">
					<div class="adm-card__head"><h3>Luồng xử lý <?php echo $online ? 'thanh toán online' : 'Ship COD'; ?></h3></div>
					<ol style="padding-left:18px;margin:0;line-height:1.9;color:#475569;font-size:12.5px">
						<?php if ($online): ?>
							<li>Khách đặt hàng → chuyển sang VNPAY (đơn <b>chờ thanh toán</b>, chưa trừ kho).</li>
							<li>VNPAY báo thành công → <b>đã thanh toán</b>, trừ kho, gửi email xác nhận.</li>
							<li>Shop <b>xác nhận & giao hàng</b> → email "đang giao".</li>
							<li>Khách nhận hàng → <b>hoàn tất</b>.</li>
							<li>Hủy sau khi đã thanh toán → <b>chờ hoàn tiền</b> → xác nhận đã hoàn tiền.</li>
						<?php else: ?>
							<li>Khách đặt hàng → trừ kho, gửi email xác nhận (<b>chờ xác nhận</b>).</li>
							<li>Shop <b>xác nhận & giao hàng</b> → email "đang giao".</li>
							<li>Giao thành công & thu tiền → <b>đã thanh toán</b>, <b>hoàn tất</b>.</li>
							<li>Hủy đơn → hoàn kho, hoàn lượt voucher, email thông báo.</li>
						<?php endif; ?>
					</ol>
				</div>
			</div>
		</div>
	</section>
</div>
