<!DOCTYPE html>
<html lang="vi">
<head>
	<base href="<?php echo base_url(); ?>">
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<title><?php echo isset($title) ? e($title) : 'Quản trị'; ?> · <?php echo e(shop_name()); ?> Admin</title>
	<link rel="icon" type="image/png" href="public/images/iconu.png">
	<meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="public/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/all.css">
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/v4-shims.css">
	<link rel="stylesheet" href="public/css/ionicons.min.css">
	<link rel="stylesheet" href="public/css/AdminLTE.css">
	<link rel="stylesheet" href="public/css/_all-skins.min.css">
	<link rel="stylesheet" href="public/css/admin.css?v=<?php echo @filemtime(FCPATH.'public/css/admin.css'); ?>">
	<script src="public/js/jquery-2.2.3.min.js"></script>
	<script src="public/js/vendor/chart.umd.min.js"></script>
	<script src="public/ckeditor/ckeditor.js"></script>
</head>
<body class="hold-transition skin-blue sidebar-mini adm">
	<div class="wrapper">
		<?php $this->load->view('backend/modules/header'); ?>
		<?php $this->load->view('backend/modules/menu'); ?>
		<?php
		if (isset($view_path))
		{
			$this->load->view($view_path);
		}
		elseif (isset($com, $view))
		{
			$this->load->view('backend/components/'.$com.'/'.$view);
		}
		?>
	</div>
	<div class="adm-toasts" id="adm-toasts"></div>
	<script src="public/js/bootstrap.js"></script>
	<script src="public/js/app.min.js"></script>
	<script>
	window.ADM = {
		toast: function (msg, type) {
			var $t = $('<div class="adm-toast adm-toast--' + (type || 'success') + '"><i class="fa ' + (type === 'error' ? 'fa-times-circle' : 'fa-check-circle') + '"></i><span></span></div>');
			$t.find('span').text(msg); $('#adm-toasts').append($t);
			setTimeout(function () { $t.addClass('show'); }, 10);
			setTimeout(function () { $t.removeClass('show'); setTimeout(function () { $t.remove(); }, 300); }, 4000);
		}
	};
	$(function () {
		<?php if ($m = $this->session->flashdata('success')): ?>ADM.toast(<?php echo json_encode(strip_tags($m)); ?>, 'success');<?php endif; ?>
		<?php if ($m = $this->session->flashdata('error')): ?>ADM.toast(<?php echo json_encode(strip_tags($m)); ?>, 'error');<?php endif; ?>
		// Ẩn các alert flash cũ (đã hiển thị dạng toast)
		$('.content-wrapper .alert-success, .content-wrapper .alert-error').closest('.row').hide();
	});
	</script>
</body>
</html>
