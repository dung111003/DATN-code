<div class="adm-foot">
	<span>Hiển thị <b><?php echo $total ? $offset + 1 : 0; ?>–<?php echo $offset + $count; ?></b> trên tổng <b><?php echo number_format($total); ?></b> bản ghi</span>
	<?php echo $pagination; ?>
	<form method="get" action="<?php echo e($base); ?>" style="display:flex;align-items:center;gap:6px">
		<?php foreach ($_GET as $k => $v): if (in_array($k, array('per_page', 'page')) || is_array($v)) continue; ?>
			<input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>">
		<?php endforeach; ?>
		<span>Hiển thị</span>
		<select name="per_page" class="form-control input-sm" style="width:auto;height:30px" onchange="this.form.submit()">
			<?php $cur = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 15; foreach (array(15, 20, 50, 100) as $n): ?>
				<option value="<?php echo $n; ?>" <?php echo $cur === $n ? 'selected' : ''; ?>><?php echo $n; ?></option>
			<?php endforeach; ?>
		</select>
		<span>/ trang</span>
	</form>
</div>
