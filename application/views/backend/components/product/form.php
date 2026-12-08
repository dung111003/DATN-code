<?php
$r = $row ?: array('name' => '', 'catid' => '', 'producer' => '', 'price' => '', 'sale' => 0, 'number' => 10, 'sortDesc' => '', 'detail' => '', 'status' => 1, 'avatar' => '', 'img' => '');
$v = function ($k) use ($r) { return set_value($k, $r[$k], FALSE); };
$gallery = array_values(array_filter(explode('#', (string) $r['img'])));
$action = $row ? 'admin/product/update/'.(int) $row['id'] : 'admin/product/insert';
?>
<div class="content-wrapper">
	<form method="post" action="<?php echo $action; ?>" enctype="multipart/form-data" id="product-form">
	<input type="hidden" name="back" value="<?php echo e($this->input->server('HTTP_REFERER') && strpos($this->input->server('HTTP_REFERER'), 'admin/product') !== FALSE && strpos($this->input->server('HTTP_REFERER'), 'update') === FALSE ? $this->input->server('HTTP_REFERER') : ''); ?>">
	<section class="content-header">
		<h1><?php echo $row ? 'Cập nhật sản phẩm <span class="adm-id" style="font-size:14px">SP'.str_pad($row['id'], 4, '0', STR_PAD_LEFT).'</span>' : 'Thêm sản phẩm mới'; ?><small><?php echo $row ? e($row['name']) : 'Nhập thông tin, giá bán và hình ảnh sản phẩm'; ?></small></h1>
		<div class="breadcrumb">
			<a class="btn btn-sm btn-default" href="admin/product"><i class="fa fa-arrow-left"></i> Quay lại</a>
			<?php if ($row): ?><a class="btn btn-sm btn-default" target="_blank" href="<?php echo e(base_url($row['alias'])); ?>"><i class="fa fa-external-link"></i> Xem trên web</a><?php endif; ?>
			<button class="btn btn-sm btn-primary" type="submit"><i class="fa fa-save"></i> Lưu sản phẩm</button>
		</div>
	</section>
	<section class="content">
		<?php if (validation_errors()): ?><div class="alert alert-danger" style="border-radius:12px"><?php echo validation_errors(); ?></div><?php endif; ?>
		<div class="adm-grid adm-grid--2-1">
			<div>
				<div class="adm-form-card">
					<h4><i class="fa fa-info-circle"></i> Thông tin chung</h4>
					<div class="form-group"><label>Tên sản phẩm *</label><input type="text" name="name" class="form-control" value="<?php echo e($v('name')); ?>" placeholder="VD: iPhone 15 Pro Max 256GB"><?php echo form_error('name', '<div class="error">', '</div>'); ?></div>
					<div class="row">
						<div class="col-sm-6 form-group"><label>Danh mục *</label>
							<select name="catid" class="form-control">
								<option value="">— Chọn danh mục —</option>
								<?php foreach ($tree as $c): ?>
									<option value="<?php echo (int) $c['id']; ?>" <?php echo $v('catid') == $c['id'] ? 'selected' : ''; ?> style="font-weight:700"><?php echo e($c['name']); ?></option>
									<?php foreach ($c['children'] as $s): ?><option value="<?php echo (int) $s['id']; ?>" <?php echo $v('catid') == $s['id'] ? 'selected' : ''; ?>>&nbsp;&nbsp;└ <?php echo e($s['name']); ?></option><?php endforeach; ?>
								<?php endforeach; ?>
							</select><?php echo form_error('catid', '<div class="error">', '</div>'); ?></div>
						<div class="col-sm-6 form-group"><label>Nhà cung cấp *</label>
							<select name="producer" class="form-control">
								<option value="">— Chọn nhà cung cấp —</option>
								<?php foreach ($producers as $p): ?><option value="<?php echo (int) $p['id']; ?>" <?php echo $v('producer') == $p['id'] ? 'selected' : ''; ?>><?php echo e($p['name']); ?></option><?php endforeach; ?>
							</select><?php echo form_error('producer', '<div class="error">', '</div>'); ?></div>
					</div>
					<div class="form-group"><label>Mô tả ngắn</label><textarea name="sortDesc" class="form-control" rows="3" placeholder="2-3 câu giới thiệu nổi bật, hiển thị ở trang chi tiết"><?php echo e($v('sortDesc')); ?></textarea></div>
					<div class="form-group"><label>Mô tả chi tiết / thông số</label><textarea name="detail" id="detail" class="form-control"><?php echo e($v('detail')); ?></textarea></div>
				</div>
				<div class="adm-form-card">
					<h4><i class="fa fa-picture-o"></i> Hình ảnh</h4>
					<div class="row">
						<div class="col-sm-4">
							<label>Ảnh đại diện <?php echo $row ? '' : '*'; ?></label>
							<div style="border:2px dashed #dbe1ea;border-radius:12px;padding:10px;text-align:center">
								<img id="avatar-preview" src="<?php echo e(product_img($r['avatar'])); ?>" style="width:100%;height:160px;object-fit:contain">
								<input type="file" name="avatar" accept="image/*" style="margin-top:8px;width:100%" onchange="if(this.files[0]){document.getElementById('avatar-preview').src=URL.createObjectURL(this.files[0])}">
							</div>
						</div>
						<div class="col-sm-8">
							<label>Ảnh chi tiết (chọn nhiều ảnh)</label>
							<input type="file" name="image_list[]" accept="image/*" multiple class="form-control" style="height:auto;padding:7px">
							<?php if ($gallery): ?>
								<p class="text-muted" style="margin:10px 0 6px;font-size:12px">Ảnh hiện có — tích chọn để xóa:</p>
								<div style="display:flex;flex-wrap:wrap;gap:8px">
									<?php foreach ($gallery as $g): ?>
										<label style="position:relative;margin:0;cursor:pointer">
											<img src="<?php echo e(product_img($g)); ?>" class="adm-thumb" style="width:76px;height:76px">
											<input type="checkbox" name="remove_img[]" value="<?php echo e($g); ?>" style="position:absolute;top:4px;right:4px" <?php echo $g === $r['avatar'] ? 'disabled title="Ảnh đại diện"' : ''; ?>>
										</label>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<p class="text-muted" style="margin-top:8px;font-size:12px"><i class="fa fa-info-circle"></i> Định dạng JPG, PNG, WEBP, GIF · tối đa 5MB/ảnh.</p>
						</div>
					</div>
				</div>
			</div>
			<div>
				<div class="adm-form-card">
					<h4><i class="fa fa-tag"></i> Giá bán</h4>
					<div class="form-group"><label>Giá gốc *</label><div class="input-group"><input type="number" name="price" id="price" class="form-control" min="0" step="1000" value="<?php echo e($v('price')); ?>"><span class="input-group-addon">₫</span></div><?php echo form_error('price', '<div class="error">', '</div>'); ?></div>
					<div class="form-group"><label>Khuyến mãi</label><div class="input-group"><input type="number" name="sale" id="sale" class="form-control" min="0" max="99" value="<?php echo e($v('sale')); ?>"><span class="input-group-addon">%</span></div><?php echo form_error('sale', '<div class="error">', '</div>'); ?></div>
					<div style="background:#fff1f2;border-radius:12px;padding:12px 14px">
						<div class="text-muted" style="font-size:12px">Giá bán sau khuyến mãi</div>
						<div id="final-price" style="font-size:24px;font-weight:800;color:#d70018">0₫</div>
						<div id="save-price" class="text-muted" style="font-size:12px"></div>
					</div>
				</div>
				<div class="adm-form-card">
					<h4><i class="fa fa-archive"></i> Kho hàng & trạng thái</h4>
					<?php if ($row): ?>
						<dl class="adm-dl" style="grid-template-columns:1fr auto">
							<dt>Đã nhập</dt><dd><b><?php echo (int) $row['number']; ?></b></dd>
							<dt>Đã bán</dt><dd><b><?php echo (int) $row['number_buy']; ?></b></dd>
							<dt>Tồn kho</dt><dd><b style="color:#d70018"><?php echo max(0, $row['number'] - $row['number_buy']); ?></b></dd>
						</dl>
						<p class="text-muted" style="font-size:12px;margin:8px 0 0">Dùng nút <i class="fa fa-download"></i> "Nhập kho" ở danh sách để thêm hàng.</p>
					<?php else: ?>
						<div class="form-group"><label>Số lượng nhập kho ban đầu</label><input type="number" name="number" class="form-control" min="0" value="<?php echo e($v('number')); ?>"></div>
					<?php endif; ?>
					<label style="font-weight:600;margin-top:10px"><input type="checkbox" name="status" value="1" <?php echo $v('status') ? 'checked' : ''; ?>> Đang kinh doanh (hiển thị trên website)</label>
				</div>
				<?php if ($row): ?>
				<div class="adm-form-card">
					<h4><i class="fa fa-bar-chart"></i> Hiệu quả bán hàng</h4>
					<dl class="adm-dl" style="grid-template-columns:1fr auto">
						<dt>Số đơn đã thanh toán</dt><dd><b><?php echo (int) $sold_stats['orders']; ?></b></dd>
						<dt>Số lượng bán ra</dt><dd><b><?php echo (int) $sold_stats['qty']; ?></b></dd>
						<dt>Doanh thu</dt><dd><b style="color:#d70018"><?php echo money($sold_stats['revenue']); ?></b></dd>
						<dt>Đánh giá</dt><dd><span class="adm-stars"><i class="fa fa-star"></i></span> <b><?php echo $review['avg']; ?></b> (<?php echo $review['total']; ?>)</dd>
					</dl>
				</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
	</form>
</div>
<script>
CKEDITOR.replace('detail', { height: 320 });
$(function () {
	var vnd = function (n) { return new Intl.NumberFormat('vi-VN').format(Math.round(n || 0)) + '₫'; };
	function calc() {
		var p = +$('#price').val() || 0, s = +$('#sale').val() || 0;
		var f = s > 0 ? Math.round(p * (100 - s) / 100 / 1000) * 1000 : p;
		$('#final-price').text(vnd(f)); $('#save-price').text(s > 0 ? 'Tiết kiệm ' + vnd(p - f) + ' (-' + s + '%)' : 'Không khuyến mãi');
	}
	$('#price,#sale').on('input', calc); calc();
});
</script>
