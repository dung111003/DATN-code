<?php defined('BASEPATH') OR exit('No direct script access allowed');
$base = function_exists('base_url') ? base_url() : '/';
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Không tìm thấy trang</title>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;600;800&display=swap" rel="stylesheet">
<style>
	body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f3f4f7; font-family: 'Be Vietnam Pro', Arial, sans-serif; color: #111827; padding: 16px; }
	.box { background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(17,24,39,.1); padding: 44px 36px; text-align: center; max-width: 480px; width: 100%; }
	.code { font-size: 86px; font-weight: 800; line-height: 1; background: linear-gradient(135deg, #ff3b4e, #d70018); -webkit-background-clip: text; background-clip: text; color: transparent; }
	h1 { font-size: 22px; margin: 10px 0 8px; }
	p { color: #6b7280; margin: 0 0 24px; }
	a { display: inline-block; background: #d70018; color: #fff; text-decoration: none; font-weight: 600; padding: 12px 26px; border-radius: 12px; margin: 4px; }
	a.ghost { background: #fff; color: #374151; border: 1px solid #e5e7eb; }
</style>
</head>
<body>
	<div class="box">
		<div class="code">404</div>
		<h1>Không tìm thấy trang</h1>
		<p>Trang hoặc sản phẩm bạn tìm có thể đã ngừng kinh doanh hoặc đường dẫn không đúng.</p>
		<a href="<?php echo $base; ?>">Về trang chủ</a>
		<a class="ghost" href="<?php echo $base; ?>san-pham">Xem sản phẩm</a>
	</div>
</body>
</html>
