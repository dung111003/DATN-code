<?php
/** Thân báo cáo dùng chung cho trang web và bản in. $print = TRUE khi in */
$print = ! empty($print);
$catTot = 0; foreach ($categories as $c) $catTot += (int) $c['revenue'];
$prodTot = 0; foreach ($top_products as $p) $prodTot += (int) $p['revenue'];
$maxSeries = 1; foreach ($series as $p) $maxSeries = max($maxSeries, $p['revenue']);
$statusColors = array(0 => 'warning', 1 => 'info', 2 => 'success', 3 => 'danger', 4 => 'muted');
$kpis = array(
	array('Doanh thu', money($k['revenue']), Mreport::delta($k['revenue'], $kp['revenue']), FALSE, 'fa-line-chart', 'ic-red'),
	array('Số đơn hàng', number_format($k['orders_total']), Mreport::delta($k['orders_total'], $kp['orders_total']), FALSE, 'fa-shopping-cart', 'ic-blue'),
	array('Giá trị đơn TB', money($k['aov']), Mreport::delta($k['aov'], $kp['aov']), FALSE, 'fa-calculator', 'ic-violet'),
	array('Sản phẩm đã bán', number_format($k['items_sold']), Mreport::delta($k['items_sold'], $kp['items_sold']), FALSE, 'fa-cube', 'ic-green'),
	array('Tỷ lệ hủy', $k['cancel_rate'].'%', Mreport::delta($k['cancel_rate'], $kp['cancel_rate']), TRUE, 'fa-ban', 'ic-amber'),
);
?>
<div class="adm-kpis adm-kpis--5">
	<?php foreach ($kpis as $x): ?>
		<div class="adm-kpi">
			<div class="adm-kpi__icon <?php echo $x[5]; ?>"><i class="fa <?php echo $x[4]; ?>"></i></div>
			<div class="adm-kpi__label"><?php echo $x[0]; ?></div>
			<div class="adm-kpi__value" style="font-size:21px"><?php echo $x[1]; ?></div>
			<div class="adm-kpi__foot"><?php echo delta_badge($x[2], $x[3]); ?> so với kỳ trước</div>
		</div>
	<?php endforeach; ?>
</div>

<div class="adm-card" style="margin-bottom:16px">
	<div class="adm-card__head"><h3>Doanh thu theo <?php echo $r['group'] === 'month' ? 'tháng' : 'ngày'; ?><small>Online <?php echo money($k['revenue_vnpay']); ?> · Ship COD <?php echo money($k['revenue_cod']); ?> · Voucher đã giảm <?php echo money($k['discount']); ?></small></h3></div>
	<div class="adm-chart" style="height:<?php echo $print ? 240 : 300; ?>px"><canvas id="rep-revenue"></canvas></div>
</div>

<div class="adm-grid adm-grid--2-1">
	<div class="adm-card" style="padding:0">
		<div class="adm-card__head" style="padding:18px 18px 0"><h3>Chi tiết theo <?php echo $r['group'] === 'month' ? 'tháng' : 'ngày'; ?></h3></div>
		<div class="adm-table-wrap" style="<?php echo $print ? '' : 'max-height:420px;overflow:auto'; ?>">
			<table class="adm-table">
				<thead><tr><th><?php echo $r['group'] === 'month' ? 'Tháng' : 'Ngày'; ?></th><th class="num">Tổng đơn</th><th class="num">Hợp lệ</th><th class="num">Hủy</th><th class="num">SP bán</th><th class="num">Doanh thu</th><th style="width:22%"></th></tr></thead>
				<tbody>
				<?php $sum = array(0, 0, 0, 0, 0); foreach ($series as $p): $sum[0] += $p['orders']; $sum[1] += $p['valid_orders']; $sum[2] += $p['cancelled']; $sum[3] += $p['items']; $sum[4] += $p['revenue']; ?>
					<tr>
						<td class="nowrap"><b><?php echo $r['group'] === 'month' ? 'Tháng '.date('m/Y', strtotime($p['key'].'-01')) : date('d/m/Y', strtotime($p['key'])); ?></b></td>
						<td class="num"><?php echo $p['orders']; ?></td><td class="num"><?php echo $p['valid_orders']; ?></td><td class="num"><?php echo $p['cancelled']; ?></td><td class="num"><?php echo $p['items']; ?></td>
						<td class="num adm-money"><?php echo money($p['revenue']); ?></td>
						<td><div class="adm-progress"><i style="width:<?php echo round($p['revenue'] * 100 / $maxSeries); ?>%"></i></div></td>
					</tr>
				<?php endforeach; ?>
				<tr style="background:#fff1f2;font-weight:800"><td>TỔNG</td><td class="num"><?php echo $sum[0]; ?></td><td class="num"><?php echo $sum[1]; ?></td><td class="num"><?php echo $sum[2]; ?></td><td class="num"><?php echo $sum[3]; ?></td><td class="num" style="color:#d70018"><?php echo money($sum[4]); ?></td><td></td></tr>
				</tbody>
			</table>
		</div>
	</div>
	<div class="adm-card">
		<div class="adm-card__head"><h3>Trạng thái đơn hàng</h3></div>
		<table class="adm-table">
			<thead><tr><th>Trạng thái</th><th class="num">Số đơn</th><th class="num">Tỷ lệ</th></tr></thead>
			<tbody>
			<?php foreach ($status as $st => $v): ?>
				<tr><td><span class="st-badge st-<?php echo $statusColors[$st]; ?>"><?php echo e($v['label']); ?></span></td><td class="num"><?php echo number_format($v['n']); ?></td><td class="num"><?php echo $k['orders_total'] ? round($v['n'] * 100 / $k['orders_total'], 1) : 0; ?>%</td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<div class="adm-card__head" style="margin:18px 0 10px"><h3>Doanh thu theo danh mục</h3></div>
		<?php foreach ($categories as $c): $pct = $catTot ? round($c['revenue'] * 100 / $catTot, 1) : 0; ?>
			<div style="padding:5px 0">
				<div style="display:flex;justify-content:space-between;font-size:13px"><b><?php echo e($c['name']); ?></b><span><?php echo money($c['revenue']); ?> · <?php echo $pct; ?>%</span></div>
				<div class="adm-progress" style="margin-top:4px"><i style="width:<?php echo $pct; ?>%"></i></div>
			</div>
		<?php endforeach; ?>
	</div>
</div>

<div class="adm-card" style="padding:0;margin-bottom:16px">
	<div class="adm-card__head" style="padding:18px 18px 0"><h3>Top <?php echo count($top_products); ?> sản phẩm theo doanh thu</h3></div>
	<table class="adm-table">
		<thead><tr><th class="stt">Hạng</th><th>Sản phẩm</th><th>Danh mục</th><th class="num">SL bán</th><th class="num">Số đơn</th><th class="num">Doanh thu</th><th class="num">Tỷ trọng</th></tr></thead>
		<tbody>
		<?php foreach ($top_products as $i => $p): ?>
			<tr>
				<td class="stt"><span class="adm-rank r<?php echo $i + 1; ?>"><?php echo $i + 1; ?></span></td>
				<td><div class="adm-user"><?php if ( ! $print): ?><img class="adm-thumb" src="<?php echo e(product_img($p['avatar'])); ?>" alt=""><?php endif; ?><span class="adm-cell-main"><?php echo e($p['name']); ?></span></div></td>
				<td><?php echo e($p['category']); ?></td>
				<td class="num"><?php echo number_format($p['qty']); ?></td>
				<td class="num"><?php echo number_format($p['orders']); ?></td>
				<td class="num adm-money"><?php echo money($p['revenue']); ?></td>
				<td class="num"><?php echo $prodTot ? round($p['revenue'] * 100 / $prodTot, 1) : 0; ?>%</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>

<div class="adm-grid adm-grid--3">
	<div class="adm-card">
		<div class="adm-card__head"><h3>Khách hàng chi tiêu nhiều</h3></div>
		<table class="adm-table"><tbody>
		<?php foreach (array_slice($top_customers, 0, 10) as $i => $c): ?>
			<tr><td class="stt"><?php echo $i + 1; ?></td><td><span class="adm-cell-main"><?php echo e($c['fullname']); ?></span><span class="adm-cell-sub"><?php echo (int) $c['orders']; ?> đơn · <?php echo e($c['phone']); ?></span></td><td class="num adm-money"><?php echo short_money($c['spent']); ?></td></tr>
		<?php endforeach; ?>
		</tbody></table>
	</div>
	<div class="adm-card">
		<div class="adm-card__head"><h3>Khu vực mua nhiều</h3></div>
		<table class="adm-table"><tbody>
		<?php foreach (array_slice($provinces, 0, 10) as $i => $p): ?>
			<tr><td class="stt"><?php echo $i + 1; ?></td><td><b><?php echo e(short_place($p['name'])); ?></b><span class="adm-cell-sub"><?php echo (int) $p['orders']; ?> đơn</span></td><td class="num adm-money"><?php echo short_money($p['revenue']); ?></td></tr>
		<?php endforeach; ?>
		</tbody></table>
	</div>
	<div class="adm-card">
		<div class="adm-card__head"><h3>Hiệu quả voucher</h3></div>
		<table class="adm-table"><tbody>
		<?php if (empty($vouchers)): ?><tr><td class="text-muted">Không có voucher nào được dùng trong kỳ.</td></tr><?php endif; ?>
		<?php foreach (array_slice($vouchers, 0, 10) as $v): ?>
			<tr><td><span class="adm-code"><?php echo e($v['code']); ?></span><span class="adm-cell-sub"><?php echo (int) $v['uses']; ?> lượt dùng</span></td><td class="num"><b>−<?php echo short_money($v['discount']); ?></b><span class="adm-cell-sub">DT <?php echo short_money($v['revenue']); ?></span></td></tr>
		<?php endforeach; ?>
		</tbody></table>
	</div>
</div>

<script>
(function () {
	Chart.defaults.font.family = "'Be Vietnam Pro','Segoe UI',sans-serif";
	Chart.defaults.color = '#64748b';
	var s = <?php echo json_encode($series); ?>;
	var vnd = function (v) { return new Intl.NumberFormat('vi-VN').format(v) + '₫'; };
	var short = function (v) { return v >= 1e9 ? (v / 1e9).toFixed(1) + ' tỷ' : v >= 1e6 ? Math.round(v / 1e6) + ' tr' : v; };
	new Chart(document.getElementById('rep-revenue'), {
		type: 'bar',
		data: { labels: s.map(function (p) { return p.label; }), datasets: [{ label: 'Doanh thu', data: s.map(function (p) { return p.revenue; }), backgroundColor: '#d70018', borderRadius: 4, maxBarThickness: 34 }] },
		options: { maintainAspectRatio: false, layout: { padding: { left: 6 } }, animation: <?php echo $print ? 'false' : 'true'; ?>,
			plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + vnd(c.parsed.y); } } } },
			scales: { x: { grid: { display: false } }, y: { grid: { color: '#eef1f6' }, border: { display: false }, ticks: { callback: short } } } }
	});
})();
</script>
