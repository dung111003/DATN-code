<div class="content-wrapper">
	<section class="content-header">
		<h1>Thùng rác voucher<small><?php echo number_format($total); ?> voucher</small></h1>
		<div class="breadcrumb"><a class="btn btn-sm btn-default" href="admin/coupon"><i class="fa fa-arrow-left"></i> Danh sách voucher</a></div>
	</section>
	<section class="content">
		<div class="box">
			<div class="adm-table-wrap">
				<table class="adm-table">
					<thead><tr><th class="stt">STT</th><th>Mã voucher</th><th>Mức giảm</th><th>Hết hạn</th><th>Lượt dùng</th><th class="center">Thao tác</th></tr></thead>
					<tbody>
					<?php if (empty($list)): ?><tr><td colspan="6"><div class="adm-empty"><i class="fa fa-trash"></i>Thùng rác trống</div></td></tr><?php endif; ?>
					<?php foreach ($list as $i => $v): ?>
						<tr>
							<td class="stt"><?php echo $offset + $i + 1; ?></td>
							<td><span class="adm-code"><?php echo e($v['code']); ?></span><span class="adm-cell-sub"><?php echo e($v['description']); ?></span></td>
							<td><?php echo voucher_label($v); ?></td>
							<td><?php echo vn_date($v['expiration_date'], 'd/m/Y'); ?></td>
							<td><?php echo (int) $v['number_used']; ?> / <?php echo (int) $v['limit_number']; ?></td>
							<td class="center"><div class="adm-actions">
								<a class="btn adm-icon-btn primary" href="admin/coupon/restore/<?php echo (int) $v['id']; ?>" title="Khôi phục"><i class="fa fa-undo"></i></a>
								<?php if ((int) $user['role'] === 1): ?><a class="btn adm-icon-btn danger" href="admin/coupon/delete/<?php echo (int) $v['id']; ?>" title="Xóa vĩnh viễn" onclick="return confirm('Xóa vĩnh viễn voucher này?')"><i class="fa fa-times"></i></a><?php endif; ?>
							</div></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php $this->load->view('backend/modules/table_foot', array('total' => $total, 'offset' => $offset, 'count' => count($list), 'pagination' => $pagination, 'base' => 'admin/coupon/recyclebin')); ?>
		</div>
	</section>
</div>
