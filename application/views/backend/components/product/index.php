<?php
$sorts = array('newest' => 'Mới nhất', 'oldest' => 'Cũ nhất', 'bestseller' => 'Bán chạy', 'price_desc' => 'Giá cao → thấp', 'price_asc' => 'Giá thấp → cao', 'stock_asc' => 'Tồn kho ít nhất', 'discount' => 'Giảm giá nhiều', 'rating' => 'Đánh giá cao', 'name_asc' => 'Tên A → Z');
$isAdmin = (int) $user['role'] === 1;
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Quản lý sản phẩm<small>Tìm thấy <?php echo number_format($total); ?> sản phẩm</small></h1>
		<div class="breadcrumb">
			<?php if ($isAdmin): ?><a class="btn btn-sm btn-primary" href="admin/product/insert"><i class="fa fa-plus"></i> Thêm sản phẩm</a><?php endif; ?>
			<a class="btn btn-sm adm-btn-excel" href="<?php echo e(query_url('admin/product/export', array('page' => NULL))); ?>"><i class="fa fa-file-excel-o"></i> Xuất Excel</a>
			<a class="btn btn-sm btn-default" href="admin/product/recyclebin"><i class="fa fa-trash"></i> Thùng rác (<?php echo (int) $trash_count; ?>)</a>
		</div>
	</section>
	<section class="content">
		<div class="adm-kpis adm-kpis--5">
			<a class="adm-kpi" href="admin/product"><div class="adm-kpi__icon ic-slate"><i class="fa fa-cubes"></i></div><div class="adm-kpi__label">Tổng sản phẩm</div><div class="adm-kpi__value"><?php echo (int) $stats['total']; ?></div></a>
			<a class="adm-kpi" href="admin/product?status=1"><div class="adm-kpi__icon ic-green"><i class="fa fa-check"></i></div><div class="adm-kpi__label">Đang kinh doanh</div><div class="adm-kpi__value"><?php echo (int) $stats['active']; ?></div></a>
			<a class="adm-kpi" href="admin/product?sale=1"><div class="adm-kpi__icon ic-violet"><i class="fa fa-tag"></i></div><div class="adm-kpi__label">Đang khuyến mãi</div><div class="adm-kpi__value"><?php echo (int) $stats['on_sale']; ?></div></a>
			<a class="adm-kpi" href="admin/product?stock=low"><div class="adm-kpi__icon ic-amber"><i class="fa fa-exclamation-triangle"></i></div><div class="adm-kpi__label">Sắp hết hàng (≤10)</div><div class="adm-kpi__value"><?php echo (int) $stats['low_stock']; ?></div></a>
			<a class="adm-kpi" href="admin/product?stock=out"><div class="adm-kpi__icon ic-red"><i class="fa fa-ban"></i></div><div class="adm-kpi__label">Hết hàng</div><div class="adm-kpi__value"><?php echo (int) $stats['out_stock']; ?></div></a>
		</div>
		<div class="box">
			<form class="adm-toolbar" method="get" action="admin/product">
				<div class="adm-search"><i class="fa fa-search"></i><input type="text" class="form-control" name="q" value="<?php echo e($f['q']); ?>" placeholder="Tìm theo tên sản phẩm..."></div>
				<select name="cat" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi danh mục</option>
					<?php foreach ($tree as $c): ?>
						<option value="<?php echo (int) $c['id']; ?>" <?php echo $f['cat'] == $c['id'] ? 'selected' : ''; ?> style="font-weight:700"><?php echo e($c['name']); ?></option>
						<?php foreach ($c['children'] as $s): ?><option value="<?php echo (int) $s['id']; ?>" <?php echo $f['cat'] == $s['id'] ? 'selected' : ''; ?>>&nbsp;&nbsp;└ <?php echo e($s['name']); ?></option><?php endforeach; ?>
					<?php endforeach; ?>
				</select>
				<select name="producer[]" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi nhà cung cấp</option>
					<?php foreach ($producers as $p): ?><option value="<?php echo (int) $p['id']; ?>" <?php echo in_array((int) $p['id'], $f['producer']) ? 'selected' : ''; ?>><?php echo e($p['name']); ?></option><?php endforeach; ?>
				</select>
				<select name="status" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi trạng thái</option>
					<option value="1" <?php echo $f['status'] === '1' ? 'selected' : ''; ?>>Đang bán</option>
					<option value="0" <?php echo $f['status'] === '0' ? 'selected' : ''; ?>>Ngừng bán</option>
				</select>
				<select name="stock" class="form-control" onchange="this.form.submit()">
					<option value="">Mọi tồn kho</option>
					<option value="in" <?php echo $f['stock'] === 'in' ? 'selected' : ''; ?>>Còn nhiều (&gt;10)</option>
					<option value="low" <?php echo $f['stock'] === 'low' ? 'selected' : ''; ?>>Sắp hết (1-10)</option>
					<option value="out" <?php echo $f['stock'] === 'out' ? 'selected' : ''; ?>>Hết hàng</option>
				</select>
				<input type="text" name="price_min" class="form-control" style="min-width:0;width:110px" placeholder="Giá từ" value="<?php echo e($f['price_min']); ?>">
				<input type="text" name="price_max" class="form-control" style="min-width:0;width:110px" placeholder="Giá đến" value="<?php echo e($f['price_max']); ?>">
				<label style="font-weight:500 !important;margin:0 4px"><input type="checkbox" name="sale" value="1" <?php echo $f['sale'] ? 'checked' : ''; ?> onchange="this.form.submit()"> Đang giảm giá</label>
				<select name="sort" class="form-control" onchange="this.form.submit()">
					<?php foreach ($sorts as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $f['sort'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?>
				</select>
				<button class="btn btn-dark" type="submit"><i class="fa fa-filter"></i> Lọc</button>
				<a class="btn btn-soft" href="admin/product"><i class="fa fa-refresh"></i></a>
			</form>
			<div class="adm-table-wrap">
				<table class="adm-table">
					<thead><tr>
						<th class="stt">STT</th><th>Mã SP</th><th>Sản phẩm</th><th class="num">Giá bán</th><th class="center">Tồn kho</th><th class="center">Đã bán</th><th class="center">Đánh giá</th><th class="center">Đang bán</th><th class="center">Thao tác</th>
					</tr></thead>
					<tbody>
					<?php if (empty($list)): ?><tr><td colspan="9"><div class="adm-empty"><i class="fa fa-cube"></i>Không có sản phẩm phù hợp</div></td></tr><?php endif; ?>
					<?php foreach ($list as $i => $p): $stock = (int) $p['stock']; ?>
						<tr>
							<td class="stt"><?php echo $offset + $i + 1; ?></td>
							<td><span class="adm-id">SP<?php echo str_pad($p['id'], 4, '0', STR_PAD_LEFT); ?></span></td>
							<td style="min-width:320px">
								<div class="adm-user">
									<img class="adm-thumb" src="<?php echo e(product_img($p['avatar'])); ?>" alt="">
									<div>
										<span class="adm-cell-main"><?php echo e($p['name']); ?></span>
										<span class="adm-cell-sub"><i class="fa fa-folder-o"></i> <?php echo e($p['category_name'] ?: 'Chưa phân loại'); ?> · <i class="fa fa-truck"></i> <?php echo e($p['producer_name'] ?: '—'); ?></span>
									</div>
								</div>
							</td>
							<td class="num nowrap">
								<span class="adm-money adm-money--red"><?php echo money($p['final_price']); ?></span>
								<?php if ((int) $p['sale'] > 0): ?><span class="adm-cell-sub"><del><?php echo money($p['price']); ?></del> <span class="st-badge st-danger" style="padding:1px 6px">-<?php echo (int) $p['sale']; ?>%</span></span><?php endif; ?>
							</td>
							<td class="center nowrap">
								<?php echo $stock <= 0 ? '<span class="st-badge st-danger">Hết hàng</span>' : ($stock <= 10 ? '<span class="st-badge st-warning">'.$stock.' · sắp hết</span>' : '<span class="st-badge st-success">'.$stock.'</span>'); ?>
								<span class="adm-cell-sub">Đã nhập <?php echo (int) $p['number']; ?></span>
							</td>
							<td class="center"><b><?php echo (int) $p['number_buy']; ?></b></td>
							<td class="center nowrap"><?php if ((int) $p['review_count']): ?><span class="adm-stars"><i class="fa fa-star"></i></span> <b><?php echo number_format($p['avg_rating'], 1); ?></b> <span class="text-muted">(<?php echo (int) $p['review_count']; ?>)</span><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
							<td class="center"><a href="admin/product/status/<?php echo (int) $p['id']; ?>" class="adm-switch <?php echo (int) $p['status'] === 1 ? 'on' : ''; ?>" title="Bật / tắt kinh doanh"><span></span></a></td>
							<td class="center"><div class="adm-actions">
								<?php if ($isAdmin): ?><a class="btn adm-icon-btn primary" href="admin/product/update/<?php echo (int) $p['id']; ?>" title="Sửa"><i class="fa fa-pencil"></i></a>
								<button type="button" class="btn adm-icon-btn" title="Nhập kho" onclick="importStock(<?php echo (int) $p['id']; ?>, <?php echo e(json_encode($p['name'])); ?>)"><i class="fa fa-download"></i></button><?php endif; ?>
								<a class="btn adm-icon-btn" href="<?php echo e(base_url($p['alias'])); ?>" target="_blank" title="Xem trên website"><i class="fa fa-external-link"></i></a>
								<a class="btn adm-icon-btn danger" href="admin/product/trash/<?php echo (int) $p['id']; ?>" title="Xóa" onclick="return confirm('Chuyển sản phẩm vào thùng rác?')"><i class="fa fa-trash"></i></a>
							</div></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php $this->load->view('backend/modules/table_foot', array('total' => $total, 'offset' => $offset, 'count' => count($list), 'pagination' => $pagination, 'base' => 'admin/product')); ?>
		</div>
	</section>
</div>
<form id="import-form" method="post" style="display:none"><input type="hidden" name="number"></form>
<script>
function importStock(id, name) {
	var n = prompt('Nhập thêm số lượng vào kho cho:\n' + name + '\n(Số âm để điều chỉnh giảm)', '10');
	if (n === null || !parseInt(n, 10)) return;
	var f = document.getElementById('import-form');
	f.action = 'admin/product/import/' + id; f.number.value = parseInt(n, 10); f.submit();
}
</script>
