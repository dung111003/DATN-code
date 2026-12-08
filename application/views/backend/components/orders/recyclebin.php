<div class="content-wrapper">
	<section class="content-header">
		<h1>Đơn hàng đã lưu trữ<small><?php echo number_format($total); ?> đơn hàng</small></h1>
		<div class="breadcrumb"><a class="btn btn-sm btn-default" href="admin/orders"><i class="fa fa-arrow-left"></i> Danh sách đơn hàng</a></div>
	</section>
	<section class="content">
		<div class="box">
			<form class="adm-toolbar" method="get" action="admin/orders/recyclebin">
				<div class="adm-search"><i class="fa fa-search"></i><input type="text" class="form-control" name="q" value="<?php echo e($f['q']); ?>" placeholder="Mã đơn, tên, SĐT..."></div>
				<button class="btn btn-dark" type="submit"><i class="fa fa-filter"></i> Lọc</button>
			</form>
			<div class="adm-table-wrap">
				<table class="adm-table">
					<thead><tr><th class="stt">STT</th><th>Mã đơn</th><th>Khách hàng</th><th>Thanh toán</th><th>Trạng thái</th><th class="num">Tổng tiền</th><th class="center">Thao tác</th></tr></thead>
					<tbody>
					<?php if (empty($list)): ?><tr><td colspan="7"><div class="adm-empty"><i class="fa fa-archive"></i>Chưa có đơn hàng lưu trữ</div></td></tr><?php endif; ?>
					<?php foreach ($list as $i => $o): ?>
						<tr>
							<td class="stt"><?php echo $offset + $i + 1; ?></td>
							<td><a class="adm-code" href="admin/orders/detail/<?php echo (int) $o['id']; ?>">#<?php echo e($o['orderCode']); ?></a><span class="adm-cell-sub"><?php echo vn_date($o['orderdate']); ?></span></td>
							<td><span class="adm-cell-main"><?php echo e($o['fullname']); ?></span><span class="adm-cell-sub"><?php echo e($o['phone']); ?></span></td>
							<td><?php echo payment_method_badge($o['payment_type']); ?> <?php echo payment_status_badge($o['payment_status']); ?></td>
							<td><?php echo order_stage_badge($o); ?></td>
							<td class="num adm-money"><?php echo money($o['money']); ?></td>
							<td class="center"><div class="adm-actions">
								<a class="btn adm-icon-btn primary" href="admin/orders/restore/<?php echo (int) $o['id']; ?>" title="Khôi phục"><i class="fa fa-undo"></i></a>
								<?php if ((int) $user['role'] === 1): ?><a class="btn adm-icon-btn danger" href="admin/orders/delete/<?php echo (int) $o['id']; ?>" title="Xóa vĩnh viễn" onclick="return confirm('Xóa vĩnh viễn đơn hàng này? Không thể hoàn tác.')"><i class="fa fa-trash"></i></a><?php endif; ?>
							</div></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php $this->load->view('backend/modules/table_foot', array('total' => $total, 'offset' => $offset, 'count' => count($list), 'pagination' => $pagination, 'base' => 'admin/orders/recyclebin')); ?>
		</div>
	</section>
</div>
