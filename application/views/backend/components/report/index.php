<?php
$ranges = array('7d' => '7 ngày', '30d' => '30 ngày', 'this_month' => 'Tháng này', 'last_month' => 'Tháng trước', '12m' => '12 tháng', 'this_year' => 'Năm nay');
$q = array('range' => $r['range'], 'from' => $r['from'], 'to' => $r['to'], 'group' => $r['group']);
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Báo cáo thống kê<small><?php echo e($r['label']); ?>: <?php echo date('d/m/Y', strtotime($r['from'])); ?> – <?php echo date('d/m/Y', strtotime($r['to'])); ?> · so sánh với <?php echo date('d/m/Y', strtotime($r['prev_from'])); ?> – <?php echo date('d/m/Y', strtotime($r['prev_to'])); ?></small></h1>
		<div class="breadcrumb">
			<a class="btn btn-sm adm-btn-excel" href="admin/report/excel?<?php echo e(http_build_query($q)); ?>"><i class="fa fa-file-excel-o"></i> Xuất Excel (6 sheet)</a>
			<a class="btn btn-sm btn-dark" target="_blank" href="admin/report/printable?<?php echo e(http_build_query($q)); ?>"><i class="fa fa-file-pdf-o"></i> In / Lưu PDF</a>
		</div>
	</section>
	<section class="content">
		<div class="adm-range" style="margin-bottom:16px">
			<?php foreach ($ranges as $key => $lbl): ?>
				<a href="admin/report?range=<?php echo $key; ?>" class="<?php echo $r['range'] === $key ? 'active' : ''; ?>"><?php echo $lbl; ?></a>
			<?php endforeach; ?>
			<form method="get" action="admin/report">
				<input type="hidden" name="range" value="custom">
				<input type="date" name="from" value="<?php echo e($r['from']); ?>">
				<input type="date" name="to" value="<?php echo e($r['to']); ?>">
				<select name="group" class="form-control input-sm" style="height:30px;width:auto">
					<option value="day" <?php echo $r['group'] === 'day' ? 'selected' : ''; ?>>Theo ngày</option>
					<option value="month" <?php echo $r['group'] === 'month' ? 'selected' : ''; ?>>Theo tháng</option>
				</select>
				<button class="btn btn-dark btn-xs" type="submit"><i class="fa fa-filter"></i> Xem</button>
			</form>
		</div>
		<?php $this->load->view('backend/components/report/_body'); ?>
	</section>
</div>
