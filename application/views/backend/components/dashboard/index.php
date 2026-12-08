<?php
/** @var array $r @var array $k @var array $kp ... */
$ranges = array('today' => 'Hôm nay', '7d' => '7 ngày', '30d' => '30 ngày', 'this_month' => 'Tháng này', 'last_month' => 'Tháng trước', '12m' => '12 tháng', 'this_year' => 'Năm nay');
$statusColors = array(0 => '#eda100', 1 => '#2a78d6', 2 => '#1baf7a', 3 => '#e34948', 4 => '#94a3b8');
$catPalette = array('#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#6250d6', '#e34948');
$payRev = array('cod' => 0, 'vnpay' => 0); $payCnt = array('paid' => 0, 'fail' => 0, 'pending' => 0);
foreach ($payments as $p) {
	if ((int) $p['payment_status'] === 1) $payRev[(int) $p['payment_type'] === 1 ? 'vnpay' : 'cod'] += (int) $p['total'];
	if ((int) $p['payment_type'] === 1) {
		if ((int) $p['payment_status'] === 1 || (int) $p['payment_status'] === 3) $payCnt['paid'] += (int) $p['n'];
		elseif ((int) $p['payment_status'] === 2) $payCnt['fail'] += (int) $p['n'];
		else $payCnt['pending'] += (int) $p['n'];
	}
}
$vnpTotal = array_sum($payCnt);
$heatMax = 1; foreach ($heatmap as $row) $heatMax = max($heatMax, max($row));
$catTotal = 0; foreach ($categories as $c) $catTotal += (int) $c['revenue'];
$provMax = 1; foreach ($provinces as $p) $provMax = max($provMax, (int) $p['revenue']);
$topMax = 1; foreach ($top_products as $p) $topMax = max($topMax, (int) $p['revenue']);
$weekdays = array('T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN');
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Xin chào, <?php echo e($user['fullname']); ?> 👋<small>Tổng quan hoạt động kinh doanh · <?php echo e($r['label']); ?> (<?php echo date('d/m/Y', strtotime($r['from'])); ?> – <?php echo date('d/m/Y', strtotime($r['to'])); ?>)</small></h1>
		<div class="adm-range">
			<?php foreach ($ranges as $key => $lbl): ?>
				<a href="admin?range=<?php echo $key; ?>" class="<?php echo $r['range'] === $key ? 'active' : ''; ?>"><?php echo $lbl; ?></a>
			<?php endforeach; ?>
			<form method="get" action="admin">
				<input type="hidden" name="range" value="custom">
				<input type="date" name="from" value="<?php echo e($r['from']); ?>">
				<input type="date" name="to" value="<?php echo e($r['to']); ?>">
				<button class="btn btn-dark btn-xs" type="submit"><i class="fa fa-filter"></i></button>
			</form>
			<a href="admin/report?<?php echo e(http_build_query(array('range' => $r['range'], 'from' => $r['from'], 'to' => $r['to']))); ?>" class="btn btn-primary btn-xs" style="color:#fff"><i class="fa fa-file-excel-o"></i> Báo cáo</a>
		</div>
	</section>

	<section class="content">
		<!-- KPI -->
		<div class="adm-kpis">
			<div class="adm-kpi adm-kpi--hero">
				<div class="adm-kpi__icon"><i class="fa fa-line-chart"></i></div>
				<div class="adm-kpi__label">Doanh thu (đã thanh toán)</div>
				<div class="adm-kpi__value"><?php echo money($k['revenue']); ?></div>
				<div class="adm-kpi__foot"><?php echo delta_badge(Mreport::delta($k['revenue'], $kp['revenue'])); ?> so với kỳ trước (<?php echo short_money($kp['revenue']); ?>)</div>
				<div class="adm-spark"><canvas id="spark-rev"></canvas></div>
			</div>
			<div class="adm-kpi">
				<div class="adm-kpi__icon ic-blue"><i class="fa fa-shopping-cart"></i></div>
				<div class="adm-kpi__label">Đơn hàng</div>
				<div class="adm-kpi__value"><?php echo number_format($k['orders_total']); ?> <small><?php echo number_format($k['orders_valid']); ?> hợp lệ</small></div>
				<div class="adm-kpi__foot"><?php echo delta_badge(Mreport::delta($k['orders_total'], $kp['orders_total'])); ?> · <?php echo $k['orders_pending']; ?> chờ duyệt · <?php echo $k['await_pay']; ?> chờ TT</div>
				<div class="adm-spark"><canvas id="spark-ord"></canvas></div>
			</div>
			<div class="adm-kpi">
				<div class="adm-kpi__icon ic-violet"><i class="fa fa-calculator"></i></div>
				<div class="adm-kpi__label">Giá trị đơn trung bình (AOV)</div>
				<div class="adm-kpi__value"><?php echo money($k['aov']); ?></div>
				<div class="adm-kpi__foot"><?php echo delta_badge(Mreport::delta($k['aov'], $kp['aov'])); ?> · <?php echo number_format($k['items_sold']); ?> sản phẩm đã bán</div>
			</div>
			<div class="adm-kpi">
				<div class="adm-kpi__icon ic-green"><i class="fa fa-user-plus"></i></div>
				<div class="adm-kpi__label">Khách hàng mới</div>
				<div class="adm-kpi__value"><?php echo number_format($k['new_customers']); ?> <small><?php echo number_format($k['buyers']); ?> người mua</small></div>
				<div class="adm-kpi__foot"><?php echo delta_badge(Mreport::delta($k['new_customers'], $kp['new_customers'])); ?> · Tổng <?php echo number_format($totals['customers']); ?> khách</div>
			</div>
		</div>
		<div class="adm-kpis adm-kpis--6">
			<div class="adm-kpi"><div class="adm-kpi__label">Tỷ lệ giao thành công</div><div class="adm-kpi__value" style="font-size:20px"><?php echo $k['success_rate']; ?>%</div><div class="adm-kpi__foot"><?php echo number_format($k['orders_done']); ?> đơn đã giao</div></div>
			<div class="adm-kpi"><div class="adm-kpi__label">Tỷ lệ hủy đơn</div><div class="adm-kpi__value" style="font-size:20px"><?php echo $k['cancel_rate']; ?>%</div><div class="adm-kpi__foot"><?php echo delta_badge(Mreport::delta($k['cancel_rate'], $kp['cancel_rate']), TRUE); ?> kỳ trước <?php echo $kp['cancel_rate']; ?>%</div></div>
			<div class="adm-kpi"><div class="adm-kpi__label">Chờ thu tiền (COD/đang xử lý)</div><div class="adm-kpi__value" style="font-size:20px"><?php echo short_money($k['unpaid_value']); ?></div><div class="adm-kpi__foot">Đơn hợp lệ chưa thanh toán</div></div>
			<div class="adm-kpi"><div class="adm-kpi__label">Voucher đã giảm</div><div class="adm-kpi__value" style="font-size:20px"><?php echo short_money($k['discount']); ?></div><div class="adm-kpi__foot"><?php echo $k['revenue'] ? round($k['discount'] * 100 / ($k['revenue'] + $k['discount']), 1) : 0; ?>% doanh thu gộp</div></div>
			<div class="adm-kpi"><div class="adm-kpi__label">Giá trị tồn kho</div><div class="adm-kpi__value" style="font-size:20px"><?php echo short_money($totals['stock_value']); ?></div><div class="adm-kpi__foot"><?php echo number_format($totals['products']); ?> sản phẩm đang bán</div></div>
			<div class="adm-kpi"><div class="adm-kpi__label">Đánh giá trung bình</div><div class="adm-kpi__value" style="font-size:20px"><?php echo number_format($totals['rating'], 2); ?> <i class="fa fa-star" style="color:#f59e0b;font-size:16px"></i></div><div class="adm-kpi__foot"><?php echo number_format($totals['reviews']); ?> lượt đánh giá</div></div>
		</div>

		<!-- Doanh thu theo thời gian -->
		<div class="adm-grid adm-grid--2-1">
			<div class="adm-card">
				<div class="adm-card__head">
					<h3>Doanh thu theo <?php echo $r['group'] === 'month' ? 'tháng' : 'ngày'; ?><small>Tổng <?php echo money($k['revenue']); ?> · Online <?php echo short_money($k['revenue_vnpay']); ?> · Ship COD <?php echo short_money($k['revenue_cod']); ?></small></h3>
					<a href="admin/report?range=<?php echo e($r['range']); ?>&amp;from=<?php echo e($r['from']); ?>&amp;to=<?php echo e($r['to']); ?>">Xem báo cáo chi tiết →</a>
				</div>
				<div class="adm-chart"><canvas id="chart-revenue"></canvas></div>
			</div>
			<div class="adm-card">
				<div class="adm-card__head"><h3>Trạng thái đơn hàng<small><?php echo number_format($k['orders_total']); ?> đơn trong kỳ</small></h3><a href="admin/orders">Quản lý →</a></div>
				<div class="adm-chart adm-chart--sm"><canvas id="chart-status"></canvas></div>
				<div class="adm-legend">
					<?php foreach ($status as $s => $v): ?>
						<div><i style="background:<?php echo $statusColors[$s]; ?>"></i><span><?php echo e($v['label']); ?></span><b><?php echo number_format($v['n']); ?></b>&nbsp;<em class="text-muted" style="font-style:normal;width:46px;text-align:right"><?php echo $k['orders_total'] ? round($v['n'] * 100 / $k['orders_total']) : 0; ?>%</em></div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="adm-grid adm-grid--3">
			<div class="adm-card">
				<div class="adm-card__head"><h3>Số đơn hàng<small>Hợp lệ và bị hủy theo <?php echo $r['group'] === 'month' ? 'tháng' : 'ngày'; ?></small></h3></div>
				<div class="adm-chart adm-chart--sm"><canvas id="chart-orders"></canvas></div>
			</div>
			<div class="adm-card">
				<div class="adm-card__head"><h3>Hình thức thanh toán<small>Doanh thu đã thu: Ship COD và Online</small></h3><a href="admin/orders?payment_type=1">Đơn online →</a></div>
				<div class="adm-chart adm-chart--sm"><canvas id="chart-payment"></canvas></div>
				<div class="adm-legend">
					<div><i style="background:#2a78d6"></i><span>Thanh toán online</span><b><?php echo money($payRev['vnpay']); ?></b></div>
					<div><i style="background:#1baf7a"></i><span>Ship COD</span><b><?php echo money($payRev['cod']); ?></b></div>
					<div><i style="background:transparent;border:1px solid #cbd5e1"></i><span>Tỷ lệ thanh toán online thành công</span><b><?php echo $vnpTotal ? round($payCnt['paid'] * 100 / $vnpTotal) : 0; ?>%</b></div>
				</div>
			</div>
			<div class="adm-card">
				<div class="adm-card__head"><h3>Doanh thu theo danh mục<small>Tỷ trọng trên doanh thu hàng hóa</small></h3></div>
				<div class="adm-chart adm-chart--sm"><canvas id="chart-category"></canvas></div>
			</div>
		</div>

		<div class="adm-grid adm-grid--2-1">
			<div class="adm-card">
				<div class="adm-card__head"><h3>Top sản phẩm bán chạy<small>Theo doanh thu trong kỳ</small></h3><a href="admin/product?sort=sold_desc">Tất cả sản phẩm →</a></div>
				<div class="adm-table-wrap">
					<table class="adm-table">
						<thead><tr><th>#</th><th>Sản phẩm</th><th class="num">SL bán</th><th class="num">Đơn</th><th>Doanh thu</th></tr></thead>
						<tbody>
						<?php if (empty($top_products)): ?><tr><td colspan="5" class="adm-empty">Chưa có dữ liệu</td></tr><?php endif; ?>
						<?php foreach ($top_products as $i => $p): ?>
							<tr>
								<td><span class="adm-rank r<?php echo $i + 1; ?>"><?php echo $i + 1; ?></span></td>
								<td><div class="adm-user"><img class="adm-thumb" src="<?php echo e(product_img($p['avatar'])); ?>" alt=""><div><span class="adm-cell-main"><?php echo e(mb_strimwidth($p['name'], 0, 52, '…')); ?></span><span class="adm-cell-sub"><?php echo e($p['category']); ?></span></div></div></td>
								<td class="num"><?php echo number_format($p['qty']); ?></td>
								<td class="num"><?php echo number_format($p['orders']); ?></td>
								<td style="min-width:170px"><span class="adm-money"><?php echo money($p['revenue']); ?></span><div class="adm-progress" style="margin-top:5px"><i style="width:<?php echo round($p['revenue'] * 100 / $topMax); ?>%"></i></div></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
			<div class="adm-card">
				<div class="adm-card__head"><h3>Khách hàng thân thiết<small>Chi tiêu cao nhất trong kỳ</small></h3><a href="admin/customer">Xem →</a></div>
				<?php foreach ($top_customers as $i => $c): ?>
					<div class="adm-user" style="padding:8px 0;border-bottom:1px solid #eef1f6">
						<span class="adm-avatar"><?php echo e(mb_strtoupper(mb_substr(trim($c['fullname']), 0, 1))); ?></span>
						<div style="flex:1;min-width:0"><span class="adm-cell-main"><?php echo e($c['fullname']); ?></span><span class="adm-cell-sub"><?php echo (int) $c['orders']; ?> đơn · <?php echo e($c['phone']); ?></span></div>
						<b class="adm-money"><?php echo short_money($c['spent']); ?></b>
					</div>
				<?php endforeach; ?>
				<?php if (empty($top_customers)): ?><p class="adm-empty">Chưa có dữ liệu</p><?php endif; ?>
			</div>
		</div>

		<div class="adm-grid adm-grid--1-1">
			<div class="adm-card">
				<div class="adm-card__head"><h3>Thời điểm đặt hàng<small>Số đơn theo giờ trong ngày và thứ trong tuần</small></h3></div>
				<div class="adm-heat">
					<div class="hlbl"></div>
					<?php for ($h = 0; $h < 24; $h++): ?><div class="hlbl"><?php echo $h % 3 === 0 ? $h.'h' : ''; ?></div><?php endfor; ?>
					<?php foreach ($heatmap as $wd => $row): ?>
						<div class="lbl"><?php echo $weekdays[$wd]; ?></div>
						<?php foreach ($row as $h => $n): $a = $n ? 0.12 + 0.88 * $n / $heatMax : 0; ?>
							<div title="<?php echo $weekdays[$wd].' '.$h.'h: '.$n.' đơn'; ?>" style="background:<?php echo $n ? 'rgba(215,0,24,'.round($a, 2).')' : '#f1f5f9'; ?>"></div>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</div>
				<div style="display:flex;align-items:center;gap:8px;margin-top:10px;font-size:11.5px;color:#64748b">Ít <span style="flex:0 0 120px;height:8px;border-radius:4px;background:linear-gradient(90deg,rgba(215,0,24,.12),#d70018)"></span> Nhiều (tối đa <?php echo $heatMax; ?> đơn)</div>
			</div>
			<div class="adm-card">
				<div class="adm-card__head"><h3>Doanh thu theo tỉnh / thành<small>Top khu vực mua nhiều nhất</small></h3></div>
				<?php foreach ($provinces as $i => $p): ?>
					<div style="display:flex;align-items:center;gap:10px;padding:6px 0">
						<span class="adm-rank r<?php echo $i + 1; ?>"><?php echo $i + 1; ?></span>
						<div style="flex:1;min-width:0">
							<div style="display:flex;justify-content:space-between;font-size:13px"><b><?php echo e($p['name']); ?></b><span><?php echo money($p['revenue']); ?> <span class="text-muted">· <?php echo (int) $p['orders']; ?> đơn</span></span></div>
							<div class="adm-progress" style="margin-top:5px"><i style="width:<?php echo round($p['revenue'] * 100 / $provMax); ?>%;background:#2a78d6"></i></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="adm-grid adm-grid--2-1">
			<div class="adm-card" style="padding:0">
				<div class="adm-card__head" style="padding:18px 18px 0"><h3>Đơn hàng gần đây</h3><a href="admin/orders">Tất cả đơn hàng →</a></div>
				<div class="adm-table-wrap">
					<table class="adm-table">
						<thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Thời gian</th><th>Thanh toán</th><th>Trạng thái</th><th class="num">Tổng tiền</th></tr></thead>
						<tbody>
						<?php foreach ($recent as $o): ?>
							<tr>
								<td><a class="adm-code" href="admin/orders/detail/<?php echo (int) $o['id']; ?>">#<?php echo e($o['orderCode']); ?></a></td>
								<td><span class="adm-cell-main"><?php echo e($o['fullname']); ?></span><span class="adm-cell-sub"><?php echo e($o['phone']); ?></span></td>
								<td><span class="adm-cell-sub" style="margin:0"><?php echo vn_date($o['orderdate']); ?></span></td>
								<td><?php echo payment_method_badge($o['payment_type']); ?> <?php echo payment_status_badge($o['payment_status']); ?></td>
								<td><?php echo order_status_badge($o['status']); ?></td>
								<td class="num adm-money"><?php echo money($o['money']); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
			<div class="adm-card">
				<div class="adm-card__head"><h3>Cảnh báo tồn kho<small>Sản phẩm còn ≤ 10</small></h3><a href="admin/product?stock=low">Xem →</a></div>
				<?php foreach ($low_stock as $p): ?>
					<div class="adm-user" style="padding:7px 0;border-bottom:1px solid #eef1f6">
						<img class="adm-thumb" src="<?php echo e(product_img($p['avatar'])); ?>" alt="">
						<div style="flex:1;min-width:0"><span class="adm-cell-main" style="font-size:12.5px"><?php echo e(mb_strimwidth($p['name'], 0, 48, '…')); ?></span><span class="adm-cell-sub">Đã bán <?php echo (int) $p['number_buy']; ?></span></div>
						<?php echo (int) $p['stock'] <= 0 ? '<span class="st-badge st-danger">Hết hàng</span>' : '<span class="st-badge st-warning">Còn '.(int) $p['stock'].'</span>'; ?>
					</div>
				<?php endforeach; ?>
				<?php if ($vouchers): ?>
					<div class="adm-card__head" style="margin:18px 0 8px"><h3>Voucher dùng nhiều</h3><a href="admin/coupon">Xem →</a></div>
					<?php foreach ($vouchers as $v): ?>
						<div style="display:flex;justify-content:space-between;padding:5px 0;font-size:13px"><span class="adm-code"><?php echo e($v['code']); ?></span><span><?php echo (int) $v['uses']; ?> lượt · <b>−<?php echo short_money($v['discount']); ?></b></span></div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
</div>

<script>
(function () {
	Chart.defaults.font.family = "'Be Vietnam Pro','Segoe UI',sans-serif";
	Chart.defaults.font.size = 12;
	Chart.defaults.color = '#64748b';
	Chart.defaults.plugins.tooltip.backgroundColor = '#0f172a';
	Chart.defaults.plugins.tooltip.padding = 10;
	Chart.defaults.plugins.tooltip.cornerRadius = 8;
	Chart.defaults.plugins.tooltip.titleFont = { weight: '700' };
	var vnd = function (v) { return new Intl.NumberFormat('vi-VN').format(v) + '₫'; };
	var short = function (v) { return v >= 1e9 ? (v / 1e9).toFixed(1).replace('.0', '') + ' tỷ' : v >= 1e6 ? Math.round(v / 1e6) + ' tr' : v >= 1e3 ? Math.round(v / 1e3) + 'k' : v; };
	var grid = { color: '#eef1f6', drawTicks: false };
	var series = <?php echo json_encode($series); ?>;
	var prev = <?php echo json_encode($prev_series); ?>;
	var labels = series.map(function (s) { return s.label; });

	// Doanh thu: kỳ này vs kỳ trước (cùng đơn vị, một trục)
	var ctx = document.getElementById('chart-revenue').getContext('2d');
	var grad = ctx.createLinearGradient(0, 0, 0, 300);
	grad.addColorStop(0, 'rgba(215,0,24,.22)'); grad.addColorStop(1, 'rgba(215,0,24,0)');
	new Chart(ctx, {
		type: 'line',
		data: { labels: labels, datasets: [
			{ label: 'Kỳ này', data: series.map(function (s) { return s.revenue; }), borderColor: '#d70018', backgroundColor: grad, fill: true, tension: .35, borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, pointHoverBackgroundColor: '#d70018', pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2 },
			{ label: 'Kỳ trước', data: prev.map(function (s) { return s.revenue; }), borderColor: '#94a3b8', borderDash: [5, 5], fill: false, tension: .35, borderWidth: 1.5, pointRadius: 0, pointHoverRadius: 4 }
		] },
		options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
			plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, pointStyle: 'line', boxWidth: 20 } },
				tooltip: { callbacks: { title: function (it) { return it[0].label; }, label: function (c) { return ' ' + c.dataset.label + ': ' + vnd(c.parsed.y); } } } },
			scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } }, y: { grid: grid, border: { display: false }, ticks: { callback: short, padding: 8 }, beginAtZero: true } } }
	});

	// Đơn hàng hợp lệ / hủy (stacked)
	new Chart(document.getElementById('chart-orders'), {
		type: 'bar',
		data: { labels: labels, datasets: [
			{ label: 'Hợp lệ', data: series.map(function (s) { return s.valid_orders; }), backgroundColor: '#2a78d6', borderRadius: 4, borderSkipped: false, borderColor: '#fff', borderWidth: { top: 2 } , maxBarThickness: 22 },
			{ label: 'Bị hủy', data: series.map(function (s) { return s.cancelled; }), backgroundColor: '#eb6834', borderRadius: 4, borderSkipped: false, maxBarThickness: 22 }
		] },
		options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
			plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
			scales: { x: { stacked: true, grid: { display: false }, ticks: { maxTicksLimit: 8 } }, y: { stacked: true, grid: grid, border: { display: false }, ticks: { precision: 0 } } } }
	});

	// Trạng thái
	var st = <?php echo json_encode(array_values($status)); ?>;
	new Chart(document.getElementById('chart-status'), {
		type: 'doughnut',
		data: { labels: st.map(function (s) { return s.label; }), datasets: [{ data: st.map(function (s) { return s.n; }), backgroundColor: <?php echo json_encode(array_values($statusColors)); ?>, borderColor: '#fff', borderWidth: 2, hoverOffset: 6 }] },
		options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } }
	});

	// Phương thức thanh toán
	new Chart(document.getElementById('chart-payment'), {
		type: 'doughnut',
		data: { labels: ['Thanh toán online', 'Ship COD'], datasets: [{ data: [<?php echo $payRev['vnpay']; ?>, <?php echo $payRev['cod']; ?>], backgroundColor: ['#2a78d6', '#1baf7a'], borderColor: '#fff', borderWidth: 2, hoverOffset: 6 }] },
		options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + vnd(c.parsed); } } } } }
	});

	// Danh mục (một chuỗi số liệu -> một màu)
	var cats = <?php echo json_encode($categories); ?>;
	new Chart(document.getElementById('chart-category'), {
		type: 'bar',
		data: { labels: cats.map(function (c) { return c.name; }), datasets: [{ label: 'Doanh thu', data: cats.map(function (c) { return +c.revenue; }), backgroundColor: '#d70018', borderRadius: 4, maxBarThickness: 18 }] },
		options: { indexAxis: 'y', maintainAspectRatio: false,
			plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + vnd(c.parsed.x) + ' (' + Math.round(c.parsed.x * 100 / <?php echo max(1, $catTotal); ?>) + '%)'; } } } },
			scales: { x: { grid: grid, border: { display: false }, ticks: { callback: short } }, y: { grid: { display: false } } } }
	});

	// Sparklines
	function spark(id, data, color) {
		new Chart(document.getElementById(id), { type: 'line', data: { labels: labels, datasets: [{ data: data, borderColor: color, borderWidth: 2, pointRadius: 0, tension: .4, fill: false }] },
			options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: false } }, scales: { x: { display: false }, y: { display: false } } } });
	}
	spark('spark-rev', series.map(function (s) { return s.revenue; }), 'rgba(255,255,255,.9)');
	spark('spark-ord', series.map(function (s) { return s.orders; }), '#2a78d6');
})();
</script>
