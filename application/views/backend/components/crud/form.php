<?php
/** Form CRUD tự sinh. Field: name => array(label, type, rules, options, help, width) */
$action = $row ? $c['base'].'/update/'.(int) $row['id'] : $c['base'].'/insert';
$hasEditor = FALSE;
?>
<div class="content-wrapper">
	<form method="post" action="<?php echo $action; ?>" enctype="multipart/form-data">
	<section class="content-header">
		<h1><?php echo $row ? 'Cập nhật '.e($c['item']) : 'Thêm '.e($c['item']).' mới'; ?><small><?php echo e($c['title']); ?><?php echo $row ? ' · Mã '.$c['prefix'].str_pad($row['id'], 4, '0', STR_PAD_LEFT) : ''; ?></small></h1>
		<div class="breadcrumb">
			<a class="btn btn-sm btn-default" href="<?php echo $c['base']; ?>"><i class="fa fa-arrow-left"></i> Quay lại</a>
			<button class="btn btn-sm btn-primary" type="submit"><i class="fa fa-save"></i> Lưu</button>
		</div>
	</section>
	<section class="content">
		<?php if (validation_errors()): ?><div class="alert alert-danger" style="border-radius:12px"><?php echo validation_errors(); ?></div><?php endif; ?>
		<div class="adm-form-card">
			<div class="row">
			<?php foreach ($c['fields'] as $name => $f):
				list($label, $type) = $f;
				$opts = isset($f[3]) ? $f[3] : array();
				$help = isset($f[4]) ? $f[4] : '';
				$width = isset($f[5]) ? $f[5] : 6;
				$cur = $row && isset($row[$name]) && $type !== 'password' ? $row[$name] : (isset($opts['default']) ? $opts['default'] : '');
				$val = set_value($name, $cur, FALSE);
				$req = ! empty($f[2]) && is_string($f[2]) && strpos($f[2], 'required') !== FALSE;
			?>
				<div class="col-sm-<?php echo $width; ?> form-group">
					<?php if ($type !== 'checkbox'): ?><label><?php echo e($label); ?><?php echo $req ? ' *' : ''; ?></label><?php endif; ?>
					<?php switch ($type):
						case 'textarea': ?><textarea name="<?php echo $name; ?>" class="form-control" rows="<?php echo isset($opts['rows']) ? $opts['rows'] : 4; ?>"><?php echo e($val); ?></textarea><?php break;
						case 'editor': $hasEditor = TRUE; ?><textarea name="<?php echo $name; ?>" id="ed-<?php echo $name; ?>" class="form-control ck-editor"><?php echo e($val); ?></textarea><?php break;
						case 'select': ?>
							<select name="<?php echo $name; ?>" class="form-control">
								<?php foreach ($opts['items'] as $k => $lbl): ?><option value="<?php echo e($k); ?>" <?php echo (string) $val === (string) $k ? 'selected' : ''; ?>><?php echo e($lbl); ?></option><?php endforeach; ?>
							</select><?php break;
						case 'checkbox': ?><label style="font-weight:600;margin-top:24px"><input type="checkbox" name="<?php echo $name; ?>" value="1" <?php echo ($row ? (int) $cur : (isset($opts['default']) ? $opts['default'] : 1)) ? 'checked' : ''; ?>> <?php echo e($label); ?></label><?php break;
						case 'image': $dir = isset($opts['dir']) ? $opts['dir'] : 'public/images/'; ?>
							<div style="display:flex;gap:12px;align-items:center">
								<img id="pv-<?php echo $name; ?>" src="<?php echo $cur && is_file(FCPATH.$dir.$cur) ? e($dir.$cur) : 'public/images/no-image.svg'; ?>" style="width:<?php echo isset($opts['wide']) ? '180px' : '90px'; ?>;height:90px;object-fit:<?php echo isset($opts['wide']) ? 'cover' : 'contain'; ?>;border:1px solid #e5e9f0;border-radius:12px;background:#fff">
								<input type="file" name="<?php echo $name; ?>" accept="image/*" onchange="if(this.files[0])document.getElementById('pv-<?php echo $name; ?>').src=URL.createObjectURL(this.files[0])">
							</div><?php break;
						case 'html': echo call_user_func($opts['render'], $row); break;
						default: ?><input type="<?php echo in_array($type, array('number', 'email', 'date', 'password', 'tel')) ? $type : 'text'; ?>" name="<?php echo $name; ?>" class="form-control" value="<?php echo $type === 'password' ? '' : e($val); ?>" <?php echo isset($opts['placeholder']) ? 'placeholder="'.e($opts['placeholder']).'"' : ''; ?> <?php echo $type === 'password' ? 'autocomplete="new-password"' : ''; ?>>
					<?php endswitch; ?>
					<?php if ($help): ?><small class="text-muted"><?php echo $help; ?></small><?php endif; ?>
					<?php echo form_error($name, '<div class="error">', '</div>'); ?>
				</div>
			<?php endforeach; ?>
			</div>
		</div>
	</section>
	</form>
</div>
<?php if ($hasEditor): ?><script>$('.ck-editor').each(function () { CKEDITOR.replace(this.id, { height: 360 }); });</script><?php endif; ?>
