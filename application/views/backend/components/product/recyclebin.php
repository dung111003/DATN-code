<div class="content-wrapper">
	<section class="content-header">
		<h1>Thùng rác sản phẩm<small><?php echo number_format($total); ?> sản phẩm</small></h1>
		<div class="breadcrumb"><a class="btn btn-sm btn-default" href="admin/product"><i class="fa fa-arrow-left"></i> Danh sách sản phẩm</a></div>
	</section>
	<section class="content">
		<div class="box">
			<form class="adm-toolbar" method="get" action="admin/product/recyclebin">
				<div class="adm-search"><i class="fa fa-search"></i><input type="text" class="form-control" name="q" value="<?php echo e($f['q']); ?>" placeholder="Tìm sản phẩm..."></div>
				<button class="btn btn-dark" type="submit"><i class="fa fa-filter"></i> Lọc</button>
			</form>
			<div class="adm-table-wrap">
				<table class="adm-table">
					<thead><tr><th class="stt">STT</th><th>Mã SP</th><th>Sản phẩm</th><th class="num">Giá bán</th><th class="center">Đã bán</th><th class="center">Thao tác</th></tr></thead>
					<tbody>
					<?php if (empty($list)): ?><tr><td colspan="6"><div class="adm-empty"><i class="fa fa-trash"></i>Thùng rác trống</div></td></tr><?php endif; ?>
					<?php foreach ($list as $i => $p): ?>
						<tr>
							<td class="stt"><?php echo $offset + $i + 1; ?></td>
							<td><span class="adm-id">SP<?php echo str_pad($p['id'], 4, '0', STR_PAD_LEFT); ?></span></td>
							<td><div class="adm-user"><img class="adm-thumb" src="<?php echo e(product_img($p['avatar'])); ?>" alt=""><div><span class="adm-cell-main"><?php echo e($p['name']); ?></span><span class="adm-cell-sub"><?php echo e($p['category_name']); ?></span></div></div></td>
							<td class="num adm-money"><?php echo money($p['final_price']); ?></td>
							<td class="center"><?php echo (int) $p['number_buy']; ?></td>
							<td class="center"><div class="adm-actions">
								<a class="btn adm-icon-btn primary" href="admin/product/restore/<?php echo (int) $p['id']; ?>" title="Khôi phục"><i class="fa fa-undo"></i></a>
								<?php if ((int) $user['role'] === 1): ?><a class="btn adm-icon-btn danger" href="admin/product/delete/<?php echo (int) $p['id']; ?>" title="Xóa vĩnh viễn" onclick="return confirm('Xóa vĩnh viễn sản phẩm này?')"><i class="fa fa-times"></i></a><?php endif; ?>
							</div></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php $this->load->view('backend/modules/table_foot', array('total' => $total, 'offset' => $offset, 'count' => count($list), 'pagination' => $pagination, 'base' => 'admin/product/recyclebin')); ?>
		</div>
	</section>
</div>
