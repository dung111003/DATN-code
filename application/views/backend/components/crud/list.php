<?php
/** Danh sách CRUD dùng chung. Biến: $c (cấu hình), $list, $total, $offset, $pagination, $is_trash, $trash_count, $kpis, $list_base */
$isAdmin = (int) $user['role'] === 1;
$canEdit = ! $c['admin_only'] || $isAdmin;
?>
<div class="content-wrapper">
	<section class="content-header">
		<h1><?php echo $is_trash ? 'Thùng rác · ' : ''; ?><?php echo e($c['title']); ?><small><?php echo $c['subtitle'] ? e($c['subtitle']).' · ' : ''; ?><?php echo number_format($total); ?> <?php echo e($c['item']); ?></small></h1>
		<div class="breadcrumb">
			<?php if ($is_trash): ?>
				<a class="btn btn-sm btn-default" href="<?php echo $c['base']; ?>"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
			<?php else: ?>
				<?php if ($c['can_insert'] && $canEdit): ?><a class="btn btn-sm btn-primary" href="<?php echo $c['base']; ?>/insert"><i class="fa fa-plus"></i> Thêm <?php echo e($c['item']); ?></a><?php endif; ?>
				<?php if ($c['export']): ?><a class="btn btn-sm adm-btn-excel" href="<?php echo e(query_url($c['base'].'/export', array('page' => NULL))); ?>"><i class="fa fa-file-excel-o"></i> Xuất Excel</a><?php endif; ?>
				<?php if ($c['trash']): ?><a class="btn btn-sm btn-default" href="<?php echo $c['base']; ?>/recyclebin"><i class="fa fa-trash"></i> Thùng rác (<?php echo (int) $trash_count; ?>)</a><?php endif; ?>
			<?php endif; ?>
		</div>
	</section>
	<section class="content">
		<?php if ($kpis): ?>
			<div class="adm-kpis <?php echo count($kpis) === 5 ? 'adm-kpis--5' : ''; ?>">
				<?php foreach ($kpis as $k): ?>
					<div class="adm-kpi"><div class="adm-kpi__icon <?php echo $k[3]; ?>"><i class="fa <?php echo $k[2]; ?>"></i></div><div class="adm-kpi__label"><?php echo $k[0]; ?></div><div class="adm-kpi__value"><?php echo $k[1]; ?></div></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="box">
			<form class="adm-toolbar" method="get" action="<?php echo $list_base; ?>">
				<?php if ($c['search']): ?><div class="adm-search"><i class="fa fa-search"></i><input type="text" class="form-control" name="q" value="<?php echo e($this->input->get('q')); ?>" placeholder="<?php echo e($c['search_ph']); ?>"></div><?php endif; ?>
				<?php foreach ($c['filters'] as $key => $flt): ?>
					<select name="<?php echo $key; ?>" class="form-control" onchange="this.form.submit()">
						<option value=""><?php echo e($flt[0]); ?></option>
						<?php foreach ($flt[1] as $val => $lbl): ?><option value="<?php echo e($val); ?>" <?php echo (string) $this->input->get($key) === (string) $val ? 'selected' : ''; ?>><?php echo e($lbl); ?></option><?php endforeach; ?>
					</select>
				<?php endforeach; ?>
				<?php if (count($c['sorts']) > 1): ?>
					<select name="sort" class="form-control" onchange="this.form.submit()">
						<?php foreach ($c['sorts'] as $k => $s): ?><option value="<?php echo $k; ?>" <?php echo $this->input->get('sort') === $k ? 'selected' : ''; ?>><?php echo $s[0]; ?></option><?php endforeach; ?>
					</select>
				<?php endif; ?>
				<button class="btn btn-dark" type="submit"><i class="fa fa-filter"></i> Lọc</button>
				<a class="btn btn-soft" href="<?php echo $list_base; ?>" title="Xóa bộ lọc"><i class="fa fa-refresh"></i></a>
			</form>
			<div class="adm-table-wrap">
				<table class="adm-table">
					<thead><tr>
						<th class="stt">STT</th>
						<?php foreach ($c['columns'] as $col): ?><th class="<?php echo isset($col[2]) ? $col[2] : ''; ?>"><?php echo $col[0]; ?></th><?php endforeach; ?>
						<?php if ($c['status'] && ! $is_trash): ?><th class="center"><?php echo e($c['status_label']); ?></th><?php endif; ?>
						<th class="center">Thao tác</th>
					</tr></thead>
					<tbody>
					<?php if (empty($list)): ?>
						<tr><td colspan="<?php echo count($c['columns']) + 3; ?>"><div class="adm-empty"><i class="fa fa-inbox"></i><?php echo $is_trash ? 'Thùng rác trống' : 'Không có dữ liệu phù hợp'; ?></div></td></tr>
					<?php endif; ?>
					<?php foreach ($list as $i => $row): ?>
						<tr>
							<td class="stt"><?php echo $offset + $i + 1; ?></td>
							<?php foreach ($c['columns'] as $col): ?><td class="<?php echo isset($col[2]) ? $col[2] : ''; ?>"><?php echo call_user_func($col[1], $row); ?></td><?php endforeach; ?>
							<?php if ($c['status'] && ! $is_trash): ?>
								<td class="center"><a href="<?php echo $c['base']; ?>/status/<?php echo (int) $row['id']; ?>" class="adm-switch <?php echo (int) $row['status'] === 1 ? 'on' : ''; ?>" title="Bật / tắt"><span></span></a></td>
							<?php endif; ?>
							<td class="center"><div class="adm-actions">
								<?php if ($is_trash): ?>
									<a class="btn adm-icon-btn primary" href="<?php echo $c['base']; ?>/restore/<?php echo (int) $row['id']; ?>" title="Khôi phục"><i class="fa fa-undo"></i></a>
									<?php if ($isAdmin): ?><a class="btn adm-icon-btn danger" href="<?php echo $c['base']; ?>/delete/<?php echo (int) $row['id']; ?>" title="Xóa vĩnh viễn" onclick="return confirm('Xóa vĩnh viễn? Không thể hoàn tác.')"><i class="fa fa-times"></i></a><?php endif; ?>
								<?php else: ?>
									<?php if ($c['actions']) echo call_user_func($c['actions'], $row); ?>
									<?php if ($canEdit && $c['fields']): ?><a class="btn adm-icon-btn primary" href="<?php echo $c['base']; ?>/update/<?php echo (int) $row['id']; ?>" title="Sửa"><i class="fa fa-pencil"></i></a><?php endif; ?>
									<a class="btn adm-icon-btn danger" href="<?php echo $c['base']; ?>/trash/<?php echo (int) $row['id']; ?>" title="Xóa" onclick="return confirm('<?php echo $c['trash'] ? 'Chuyển vào thùng rác?' : 'Xóa bản ghi này?'; ?>')"><i class="fa fa-trash"></i></a>
								<?php endif; ?>
							</div></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php $this->load->view('backend/modules/table_foot', array('total' => $total, 'offset' => $offset, 'count' => count($list), 'pagination' => $pagination, 'base' => $list_base)); ?>
		</div>
	</section>
</div>
