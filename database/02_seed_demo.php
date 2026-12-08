<?php
/**
 * Đổ dữ liệu demo cho website (chạy bằng CLI, sau khi đã chạy 01_upgrade_schema.sql):
 *     C:\xampp\php\php.exe database\02_seed_demo.php
 *
 * - Thêm ~66 sản phẩm mới (dùng ảnh có sẵn trong public/images/products), danh mục Masstel, HP
 * - ~60 khách hàng thành viên + khách vãng lai (email @example.com - không gửi mail thật)
 * - Xóa đơn hàng demo cũ, tạo lại ~460 đơn hàng trải dài 14 tháng (COD + VNPAY, đủ trạng thái)
 * - Giao dịch VNPAY, voucher %/tiền, đánh giá sản phẩm, tin tức, liên hệ
 * Script có thể chạy lại nhiều lần (sản phẩm/khách hàng demo không bị nhân đôi).
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
date_default_timezone_set('Asia/Ho_Chi_Minh');
mt_srand(20261027);

$db = new mysqli('localhost', 'root', '', 'db_shop');
$db->set_charset('utf8');
$ROOT = dirname(__DIR__);
$IMG = array_map('trim', file(__DIR__.'/seed_images.txt'));
$NOW = time();

function q($sql) { global $db; $r = $db->query($sql); if ($r === FALSE) { fwrite(STDERR, "SQL ERROR: ".$db->error."\n$sql\n"); exit(1); } return $r; }
function esc($s) { global $db; return $db->real_escape_string((string) $s); }
function ins($table, array $row) {
	global $db;
	$cols = array(); $vals = array();
	foreach ($row as $k => $v) { $cols[] = "`$k`"; $vals[] = $v === NULL ? 'NULL' : "'".esc($v)."'"; }
	q("INSERT INTO $table (".implode(',', $cols).") VALUES (".implode(',', $vals).")");
	return $db->insert_id;
}
function rows($sql) { $r = q($sql); $out = array(); while ($x = $r->fetch_assoc()) $out[] = $x; return $out; }
function one($sql) { $r = rows($sql); return $r ? $r[0] : NULL; }
function pick(array $a) { return $a[array_rand($a)]; }
function wpick(array $weights) { $sum = array_sum($weights); $r = mt_rand(1, $sum); foreach ($weights as $k => $w) { $r -= $w; if ($r <= 0) return $k; } return key($weights); }
function slug($s) {
	$map = array('à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a','è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e','ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i','ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o','ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u','ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d');
	$s = strtr(mb_strtolower($s, 'UTF-8'), $map);
	return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}
function img($i) { global $IMG; return $IMG[$i]; }

echo "== Danh mục & nhà cung cấp\n";
$cat = array();
foreach (rows("SELECT id, link FROM db_category WHERE trash = 1") as $r) $cat[$r['link']] = (int) $r['id'];
$newCats = array(array('Masstel', 'masstel', 'dien-thoai'), array('HP', 'hp', 'laptop'));
foreach ($newCats as $c) {
	if ( ! isset($cat[$c[1]])) {
		$cat[$c[1]] = ins('db_category', array('name' => $c[0], 'link' => $c[1], 'level' => 2, 'parentid' => $cat[$c[2]], 'orders' => '9',
			'created_at' => date('Y-m-d H:i:s'), 'created_by' => '1', 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => '1', 'trash' => 1, 'status' => 1));
	}
}
q("UPDATE db_category SET orders = CASE link WHEN 'dien-thoai' THEN '1' WHEN 'laptop' THEN '2' WHEN 'tablet' THEN '3' WHEN 'dong-ho' THEN '4' WHEN 'phu-kien' THEN '5' ELSE orders END WHERE parentid = 0");
$producers = array();
foreach (array('FPT Trading', 'Synnex FPT', 'Viettel Distribution') as $p) {
	$row = one("SELECT id FROM db_producer WHERE name = '".esc($p)."'");
	$producers[] = $row ? (int) $row['id'] : ins('db_producer', array('name' => $p, 'code' => strtoupper(slug($p)), 'keyword' => $p, 'created_at' => date('Y-m-d H:i:s'), 'created_by' => 1, 'modified' => date('Y-m-d H:i:s'), 'modified_by' => 1, 'status' => 1, 'trash' => 1));
}
$producers = array_merge(array(1, 4, 7), $producers);

echo "== Sản phẩm\n";
// [danh mục, tên, giá gốc, % giảm, ảnh đại diện, [ảnh chi tiết], loại mô tả]
$products = array(
	array('apple', 'iPhone 15 Pro Max 256GB Titan Trắng Chính Hãng VN/A', 34990000, 8, 20, array(137), 'phone'),
	array('apple', 'iPhone 15 Pro 128GB Titan Xanh Chính Hãng VN/A', 28990000, 7, 137, array(20), 'phone'),
	array('apple', 'iPhone 15 128GB Hồng Chính Hãng VN/A', 22990000, 10, 21, array(57), 'phone'),
	array('apple', 'iPhone 14 Pro 128GB Tím Chính Hãng VN/A', 26490000, 12, 6, array(148), 'phone'),
	array('apple', 'iPhone 13 256GB Xanh Lá Chính Hãng VN/A', 19990000, 9, 124, array(138, 64), 'phone'),
	array('apple', 'iPhone XR 64GB Chính Hãng (Like New 99%)', 8490000, 15, 48, array(174), 'phone'),
	array('samsung', 'Samsung Galaxy Z Fold5 5G 12GB/256GB Chính Hãng', 40990000, 18, 158, array(), 'phone'),
	array('samsung', 'Samsung Galaxy S23 FE 5G 8GB/128GB Chính Hãng', 14890000, 20, 170, array(), 'phone'),
	array('samsung', 'Samsung Galaxy S23+ 5G 8GB/256GB Chính Hãng', 24990000, 15, 110, array(32, 34, 95), 'phone'),
	array('samsung', 'Samsung Galaxy A55 5G 8GB/128GB Chính Hãng', 9990000, 8, 117, array(), 'phone'),
	array('samsung', 'Samsung Galaxy M54 5G 8GB/256GB Chính Hãng', 11490000, 12, 82, array(), 'phone'),
	array('samsung', 'Samsung Galaxy A33 5G 6GB/128GB Chính Hãng', 6990000, 10, 45, array(), 'phone'),
	array('samsung', 'Samsung Galaxy M53 5G 8GB/256GB Chính Hãng', 9490000, 18, 162, array(73), 'phone'),
	array('samsung', 'Samsung Galaxy S20 FE 8GB/128GB Chính Hãng', 8990000, 25, 4, array(), 'phone'),
	array('samsung', 'Samsung Galaxy Note 9 128GB (Like New 99%)', 5490000, 0, 109, array(), 'phone'),
	array('samsung', 'Samsung Galaxy S10 128GB (Like New 99%)', 4790000, 5, 182, array(), 'phone'),
	array('samsung', 'Samsung Galaxy S8 Plus 64GB (Like New 98%)', 2990000, 0, 0, array(), 'phone'),
	array('oppo', 'OPPO Reno11 F 5G 8GB/256GB Chính Hãng', 8990000, 5, 122, array(), 'phone'),
	array('oppo', 'OPPO Reno10 5G 8GB/256GB Chính Hãng', 9990000, 10, 128, array(146), 'phone'),
	array('oppo', 'OPPO A58 8GB/128GB Chính Hãng', 4990000, 6, 171, array(), 'phone'),
	array('oppo', 'OPPO A18 4GB/64GB Chính Hãng', 3290000, 0, 105, array(), 'phone'),
	array('oppo', 'OPPO A17k 3GB/64GB Chính Hãng', 2990000, 10, 92, array(), 'phone'),
	array('oppo', 'OPPO A74 5G 6GB/128GB Chính Hãng', 6690000, 15, 164, array(), 'phone'),
	array('oppo', 'OPPO A16 4GB/64GB Chính Hãng', 3490000, 8, 144, array(), 'phone'),
	array('xiaomi', 'Xiaomi Redmi Note 13 Pro 8GB/256GB Chính Hãng', 7290000, 6, 104, array(), 'phone'),
	array('xiaomi', 'Xiaomi Redmi Note 13 6GB/128GB Chính Hãng', 4890000, 4, 83, array(13), 'phone'),
	array('xiaomi', 'Xiaomi Redmi 13C 6GB/128GB Chính Hãng', 3490000, 8, 161, array(), 'phone'),
	array('xiaomi', 'Xiaomi Redmi Note 7 4GB/64GB Chính Hãng', 2490000, 0, 99, array(113), 'phone'),
	array('masstel', 'Điện thoại Masstel Izi 10 4G', 450000, 0, 12, array(), 'feature'),
	array('masstel', 'Điện thoại Masstel Fami 60 4G (Người già)', 690000, 10, 58, array(), 'feature'),
	array('masstel', 'Điện thoại Masstel Lux 10', 390000, 0, 140, array(), 'feature'),
	array('masstel', 'Điện thoại Masstel Fami 12 4G', 590000, 5, 143, array(), 'feature'),
	array('tablet', 'iPad Pro M1 11 inch WiFi 128GB Chính Hãng', 20990000, 12, 11, array(132, 134), 'tablet'),
	array('tablet', 'Máy tính bảng Samsung Galaxy Tab S9 FE WiFi 6GB/128GB', 9990000, 10, 86, array(), 'tablet'),
	array('tablet', 'Máy tính bảng Nokia T20 4GB/64GB', 4990000, 15, 42, array(), 'tablet'),
	array('tablet', 'Máy tính bảng Nokia T10 4G 3GB/32GB', 3190000, 6, 126, array(), 'tablet'),
	array('lenovo', 'Laptop Lenovo IdeaPad Slim 3 15IAH8 i5 12450H/16GB/512GB/Win11', 15990000, 10, 1, array(156, 184, 46, 60, 183), 'laptop'),
	array('lenovo', 'Laptop Lenovo IdeaPad Gaming 3 15ACH6 R5 5600H/8GB/512GB/RTX3050', 18490000, 14, 25, array(165, 70, 102), 'laptop'),
	array('lenovo', 'Laptop Lenovo IdeaPad 3 14ITL6 i3 1115G4/8GB/256GB/Win11', 10490000, 12, 59, array(118, 75), 'laptop'),
	array('lenovo', 'Laptop Lenovo Legion 5 Pro 16IAH7H i7 12700H/16GB/512GB/RTX3060', 39990000, 10, 186, array(), 'laptop'),
	array('asus', 'Laptop Asus TUF Gaming F15 FX506HF i5 11400H/8GB/512GB/RTX2050', 17990000, 16, 10, array(), 'laptop'),
	array('hp', 'Laptop HP Pavilion 15 eg2081TU i5 1240P/8GB/512GB/Win11', 17690000, 9, 16, array(22, 69), 'laptop'),
	array('hp', 'Laptop HP 240 G9 i3 1215U/8GB/256GB/Win11', 10990000, 7, 18, array(98, 119, 85), 'laptop'),
	array('hp', 'Laptop HP 15s fq5229TU i3 1215U/8GB/512GB/Win11', 11490000, 10, 125, array(78, 80, 71), 'laptop'),
	array('macbook', 'Laptop Apple MacBook Pro 13 inch M2 2022 8GB/256GB', 29990000, 8, 100, array(), 'laptop'),
	array('dell', 'Laptop Dell Inspiron 15 3520 i3 1215U/8GB/256GB/Win11', 11990000, 6, 150, array(), 'laptop'),
	array('dell', 'Laptop Dell Inspiron 15 3530 i5 1335U/16GB/512GB/Win11', 17990000, 8, 176, array(89, 180), 'laptop'),
	array('ban-phim', 'Bàn phím cơ Gaming E-Dra EK387 Pro Led Đỏ', 890000, 10, 7, array(35, 179, 127), 'keyboard'),
	array('ban-phim', 'Bàn phím cơ không dây DareU EK75 Pro Tri-mode', 1290000, 8, 9, array(55, 84, 66, 91, 175), 'keyboard'),
	array('ban-phim', 'Bàn phím cơ Rapoo V500 Pro Multimode', 990000, 5, 172, array(43), 'keyboard'),
	array('ban-phim', 'Bàn phím không dây Rapoo E9050G Trắng', 690000, 0, 50, array(79), 'keyboard'),
	array('chuot', 'Chuột không dây Logitech MX Master 3S', 2490000, 12, 17, array(28, 47, 131, 135, 90), 'mouse'),
	array('chuot', 'Chuột không dây Rapoo MT760 Multimode', 890000, 8, 38, array(141, 111, 167), 'mouse'),
	array('chuot', 'Chuột Bluetooth Rapoo M650 Silent Germany Edition', 450000, 10, 74, array(31, 152, 121, 169), 'mouse'),
	array('chuot', 'Chuột Gaming có dây E-Dra EM624 RGB', 290000, 0, 37, array(), 'mouse'),
	array('chuot', 'Chuột không dây Fuhlen A09B', 320000, 6, 68, array(88, 96, 115), 'mouse'),
	array('chuot', 'Chuột Gaming không dây Corsair Ironclaw RGB', 1890000, 15, 108, array(67, 52, 27), 'mouse'),
	array('chuot', 'Chuột không dây Logitech M185', 279000, 0, 76, array(), 'mouse'),
	array('chuot', 'Chuột có dây Rapoo N200 Đen', 129000, 0, 177, array(15, 51), 'mouse'),
	array('loa-tai-nghe', 'Tai nghe Bluetooth 1 bên Kanen BT05', 390000, 10, 39, array(49, 61, 151), 'audio'),
	array('loa-tai-nghe', 'Loa Bluetooth JBL Go 3 Chính Hãng', 990000, 15, 41, array(26, 129), 'audio'),
	array('sac', 'Adapter Sạc Anker Nano 3 30W GaN USB-C', 590000, 10, 14, array(116, 29, 44), 'charger'),
	array('sac', 'Pin sạc dự phòng Xiaomi 20000mAh 22.5W', 650000, 8, 173, array(), 'charger'),
	array('nam', 'Đồng hồ Citizen 41 mm Nam NH8350-83E Automatic', 6890000, 10, 153, array(), 'watch'),
);

$descs = array(
	'phone'    => array('Màn hình sắc nét, hiệu năng mạnh mẽ, camera chụp đêm ấn tượng và pin dùng thoải mái cả ngày.', array('Màn hình' => 'OLED / AMOLED, tần số quét cao', 'Chip xử lý' => 'Flagship thế hệ mới, tiến trình 4nm', 'Camera' => 'Camera chính độ phân giải cao, chống rung OIS', 'Pin & sạc' => 'Pin dung lượng lớn, hỗ trợ sạc nhanh', 'Kết nối' => '5G, Wi-Fi 6, Bluetooth 5.3, NFC', 'Bảo hành' => '12 tháng chính hãng')),
	'feature'  => array('Điện thoại phổ thông bền bỉ, pin dùng nhiều ngày, phím bấm lớn dễ sử dụng, hỗ trợ 4G VoLTE.', array('Màn hình' => '1.77 - 2.4 inch', 'Pin' => '1.000 - 1.700 mAh, chờ đến 7 ngày', 'Mạng' => '4G VoLTE', 'Tiện ích' => 'Đèn pin, Radio FM, nút SOS', 'Bảo hành' => '12 tháng')),
	'tablet'   => array('Máy tính bảng màn hình lớn, phù hợp học tập, giải trí và làm việc di động.', array('Màn hình' => '10 - 11 inch, độ phân giải cao', 'Hiệu năng' => 'Chip mạnh, đa nhiệm mượt', 'Âm thanh' => 'Loa kép / Loa 4 chiều', 'Pin' => 'Sử dụng 10 - 12 giờ', 'Bảo hành' => '12 tháng chính hãng')),
	'laptop'   => array('Laptop cấu hình mạnh, thiết kế hiện đại, đáp ứng tốt nhu cầu học tập, văn phòng, đồ họa và giải trí.', array('CPU' => 'Intel Core / AMD Ryzen thế hệ mới', 'RAM' => '8GB - 16GB, nâng cấp được', 'Ổ cứng' => 'SSD NVMe tốc độ cao', 'Màn hình' => '14 - 16 inch Full HD trở lên', 'Hệ điều hành' => 'Windows 11 bản quyền / macOS', 'Bảo hành' => '12 - 24 tháng chính hãng')),
	'keyboard' => array('Bàn phím gõ êm, độ bền cao, thiết kế gọn gàng phù hợp cả làm việc lẫn chơi game.', array('Kết nối' => 'Có dây / Bluetooth / Wireless 2.4G', 'Switch' => 'Switch cơ học bền bỉ', 'Đèn nền' => 'LED / RGB', 'Tương thích' => 'Windows, macOS, Android', 'Bảo hành' => '12 - 24 tháng')),
	'mouse'    => array('Chuột thiết kế công thái học, cảm biến chính xác, cầm nắm thoải mái khi dùng lâu.', array('Kết nối' => 'Có dây / Wireless / Bluetooth', 'DPI' => '1.000 - 8.000 DPI', 'Pin' => 'Dùng nhiều tháng / sạc USB-C', 'Tương thích' => 'Windows, macOS, Linux', 'Bảo hành' => '12 - 24 tháng')),
	'audio'    => array('Âm thanh trong trẻo, kết nối Bluetooth ổn định, thời lượng pin dài.', array('Kết nối' => 'Bluetooth 5.x', 'Pin' => '5 - 10 giờ liên tục', 'Chống nước' => 'IPX4 - IP67 (tùy mẫu)', 'Bảo hành' => '12 tháng')),
	'charger'  => array('Sạc nhanh an toàn, nhiều lớp bảo vệ chống quá nhiệt, quá dòng.', array('Công suất' => '20W - 30W', 'Cổng' => 'USB-C Power Delivery', 'Công nghệ' => 'GaN / PD / QC', 'Bảo hành' => '18 tháng')),
	'watch'    => array('Đồng hồ cơ Automatic sang trọng, mặt kính cứng, dây kim loại bền đẹp.', array('Bộ máy' => 'Automatic (cơ tự động)', 'Đường kính' => '41 mm', 'Chống nước' => '5 ATM', 'Chất liệu' => 'Thép không gỉ', 'Bảo hành' => '12 tháng quốc tế')),
);
function detail_html($name, $type) {
	global $descs;
	list($intro, $specs) = $descs[$type];
	$h = '<h3>'.htmlspecialchars($name).' - Đặc điểm nổi bật</h3><p>'.$intro.'</p><ul>';
	$h .= '<li><strong>Chính hãng 100%:</strong> nguyên hộp, đầy đủ phụ kiện, hóa đơn VAT.</li>';
	$h .= '<li><strong>Bảo hành:</strong> 1 đổi 1 trong 30 ngày nếu lỗi nhà sản xuất.</li>';
	$h .= '<li><strong>Giao nhanh:</strong> nhận hàng trong 2h nội thành, miễn phí với đơn từ 10 triệu.</li></ul>';
	$h .= '<h3>Thông số kỹ thuật</h3><table class="table table-bordered table-striped"><tbody>';
	foreach ($specs as $k => $v) $h .= '<tr><th style="width:35%">'.$k.'</th><td>'.$v.'</td></tr>';
	$h .= '</tbody></table><p>Sản phẩm phù hợp cho người dùng cần một thiết bị bền bỉ, hiệu năng ổn định với mức giá hợp lý. Liên hệ hotline để được tư vấn chi tiết và nhận ưu đãi tốt nhất.</p>';
	return $h;
}

$created = 0;
foreach ($products as $i => $p) {
	list($catLink, $name, $price, $sale, $av, $gal, $type) = $p;
	$alias = slug($name);
	if (one("SELECT id FROM db_product WHERE alias = '".esc($alias)."'")) continue;
	$priceSale = $sale > 0 ? (int) (round($price * (100 - $sale) / 100 / 1000) * 1000) : $price;
	$imgs = array_merge(array(img($av)), array_map('img', $gal));
	$createdAt = date('Y-m-d H:i:s', $NOW - mt_rand(20, 420) * 86400 - mt_rand(0, 86400));
	ins('db_product', array(
		'catid' => $cat[$catLink], 'name' => $name, 'alias' => $alias, 'avatar' => img($av), 'img' => implode('#', $imgs),
		'sortDesc' => $descs[$type][0], 'detail' => detail_html($name, $type), 'producer' => pick($producers),
		'number' => 0, 'number_buy' => 0, 'sale' => $sale, 'price' => $price, 'price_sale' => $priceSale,
		'created' => $createdAt, 'created_by' => '1', 'modified' => $createdAt, 'modified_by' => '1', 'trash' => 1, 'status' => 1,
	));
	$created++;
}
echo "   + $created sản phẩm mới\n";
// Sản phẩm cũ: điền mô tả trống, giá khuyến mãi hợp lệ
foreach (rows("SELECT p.id, p.name, p.detail, p.sortDesc, c.link FROM db_product p JOIN db_category c ON c.id = p.catid WHERE p.trash = 1") as $p) {
	$type = 'phone';
	if (in_array($p['link'], array('dell', 'asus', 'lenovo', 'macbook', 'hp', 'laptop'))) $type = 'laptop';
	elseif ($p['link'] === 'tablet') $type = 'tablet';
	elseif (in_array($p['link'], array('nam', 'nu', 'dong-ho'))) $type = 'watch';
	elseif ($p['link'] === 'chuot') $type = 'mouse';
	elseif ($p['link'] === 'ban-phim') $type = 'keyboard';
	elseif (in_array($p['link'], array('loa-tai-nghe'))) $type = 'audio';
	elseif (in_array($p['link'], array('sac', 'thiet-bi-luu-tru'))) $type = 'charger';
	if (trim(strip_tags($p['detail'])) === '') q("UPDATE db_product SET detail = '".esc(detail_html($p['name'], $type))."' WHERE id = ".$p['id']);
	if (trim($p['sortDesc']) === '') q("UPDATE db_product SET sortDesc = '".esc($descs[$type][0])."' WHERE id = ".$p['id']);
}
q("UPDATE db_product SET price_sale = price WHERE price_sale <= 0 OR price_sale > price");
q("UPDATE db_product SET sale = ROUND((price - price_sale) * 100 / price) WHERE price > 0");
q("UPDATE db_product SET status = 1 WHERE trash = 1");

echo "== Khách hàng\n";
$ho = array('Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ', 'Võ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương', 'Lý');
$dem = array('Văn', 'Thị', 'Minh', 'Thu', 'Hoàng', 'Thanh', 'Ngọc', 'Đức', 'Quốc', 'Gia', 'Bảo', 'Khánh', 'Hải', 'Phương', 'Tuấn', 'Anh');
$ten = array('An', 'Bình', 'Châu', 'Dũng', 'Giang', 'Hà', 'Hiếu', 'Hùng', 'Huy', 'Khoa', 'Lan', 'Linh', 'Long', 'Mai', 'Nam', 'Ngân', 'Nhung', 'Phúc', 'Quân', 'Quỳnh', 'Sơn', 'Tâm', 'Thảo', 'Trang', 'Trung', 'Tú', 'Vy', 'Yến', 'Đạt', 'Hằng');
$streets = array('Lê Lợi', 'Nguyễn Huệ', 'Trần Hưng Đạo', 'Lý Thường Kiệt', 'Hai Bà Trưng', 'Phan Đình Phùng', 'Quang Trung', 'Nguyễn Trãi', 'Lê Duẩn', 'Điện Biên Phủ', 'Cách Mạng Tháng 8', 'Hoàng Diệu', 'Nguyễn Văn Cừ', 'Võ Thị Sáu', 'Bạch Đằng');
$provWeights = array(1 => 26, 79 => 26, 48 => 8, 40 => 8, 31 => 6, 92 => 5, 74 => 4, 75 => 4, 22 => 3, 38 => 3, 46 => 3, 56 => 3, 27 => 3, 66 => 2, 89 => 2);
$districts = array();
foreach (rows("SELECT id, provinceid FROM db_district") as $d) $districts[(int) $d['provinceid']][] = (int) $d['id'];
$phonePrefix = array('090', '091', '093', '094', '096', '097', '098', '086', '088', '070', '079', '077', '083', '085', '036', '037', '038', '039');

$customers = array();
// Tài khoản demo cố định
$demo = one("SELECT id FROM db_customer WHERE username = 'khachhang'");
if ( ! $demo) {
	$id = ins('db_customer', array('fullname' => 'Nguyễn Văn Khách', 'username' => 'khachhang', 'password' => md5('123456'), 'address' => '12 Lê Lợi, phường Hưng Bình',
		'phone' => '0912345678', 'email' => 'khachhang@example.com', 'created' => date('Y-m-d H:i:s', $NOW - 400 * 86400), 'trash' => 1, 'status' => 1));
} else $id = (int) $demo['id'];
$customers[] = $id;
$existing = rows("SELECT id FROM db_customer WHERE email LIKE '%@example.com' AND username <> '' AND username <> 'khachhang'");
if (count($existing) < 55) {
	for ($i = count($existing); $i < 55; $i++) {
		$name = pick($ho).' '.pick($dem).' '.pick($ten);
		$user = slug(str_replace(' ', '', $name)).mt_rand(10, 99);
		if (one("SELECT id FROM db_customer WHERE username = '".esc($user)."'")) continue;
		ins('db_customer', array('fullname' => $name, 'username' => $user, 'password' => md5('123456'),
			'address' => mt_rand(1, 300).' '.pick($streets), 'phone' => pick($phonePrefix).mt_rand(1000000, 9999999),
			'email' => $user.'@example.com', 'created' => date('Y-m-d H:i:s', $NOW - (int) (pow(mt_rand(0, 1000) / 1000, 0.8) * 430 * 86400) - mt_rand(0, 86000)), 'trash' => 1, 'status' => 1));
	}
}
foreach (rows("SELECT id FROM db_customer WHERE email LIKE '%@example.com' AND username <> ''") as $r) $customers[] = (int) $r['id'];
$customers = array_values(array_unique($customers));
echo "   ".count($customers)." khách thành viên demo\n";

echo "== Voucher\n";
$vouchers = array(
	array('WELCOME10', 'percent', 10, 300000, 1000000, 500, -200, 60, 'Giảm 10% tối đa 300K cho đơn từ 1 triệu'),
	array('SALE15', 'percent', 15, 1500000, 10000000, 200, -120, 45, 'Giảm 15% tối đa 1.5 triệu cho đơn từ 10 triệu'),
	array('TECH5', 'percent', 5, 0, 0, 1000, -300, 90, 'Giảm 5% không giới hạn mức giảm'),
	array('LAPTOP8', 'percent', 8, 2000000, 15000000, 150, -90, 75, 'Giảm 8% tối đa 2 triệu khi mua laptop từ 15 triệu'),
	array('PHUKIEN20', 'percent', 20, 150000, 300000, 300, -150, 40, 'Giảm 20% tối đa 150K cho phụ kiện'),
	array('GIAM100K', 'fixed', 100000, 0, 1500000, 400, -250, 70, 'Giảm thẳng 100.000đ cho đơn từ 1.5 triệu'),
	array('GIAM500K', 'fixed', 500000, 0, 8000000, 150, -100, 50, 'Giảm thẳng 500.000đ cho đơn từ 8 triệu'),
	array('FREESHIP', 'fixed', 30000, 0, 0, 1000, -400, 120, 'Hỗ trợ phí vận chuyển 30.000đ'),
	array('VIP1TR', 'fixed', 1000000, 0, 25000000, 50, -60, 60, 'Giảm 1 triệu cho đơn từ 25 triệu'),
	array('BLACKFRIDAY', 'percent', 20, 3000000, 5000000, 300, -340, -310, 'Black Friday 2025 - đã kết thúc'),
	array('TET2026', 'percent', 12, 1000000, 3000000, 250, -270, -240, 'Lì xì Tết Bính Ngọ 2026 - đã kết thúc'),
	array('NOEL2026', 'fixed', 200000, 0, 2000000, 300, 30, 70, 'Giáng sinh 2026 - sắp diễn ra'),
);
$vmap = array();
foreach ($vouchers as $v) {
	list($code, $type, $disc, $max, $min, $limit, $startOff, $endOff, $desc) = $v;
	$row = array('code' => $code, 'type' => $type, 'discount' => $disc, 'max_discount' => $max, 'payment_limit' => $min, 'limit_number' => $limit, 'number_used' => 0,
		'start_date' => date('Y-m-d', $NOW + $startOff * 86400), 'expiration_date' => date('Y-m-d', $NOW + $endOff * 86400), 'description' => $desc,
		'created' => date('Y-m-d', $NOW + min($startOff, 0) * 86400 - 86400 * 3), 'orders' => 1, 'trash' => 1, 'status' => 1);
	$ex = one("SELECT id FROM db_discount WHERE code = '".esc($code)."'");
	if ($ex) { $vmap[$code] = $row + array('id' => (int) $ex['id']); q("UPDATE db_discount SET type='".esc($type)."', discount=$disc, max_discount=$max, payment_limit=$min, limit_number=$limit, start_date='".$row['start_date']."', expiration_date='".$row['expiration_date']."' WHERE id = ".$ex['id']); }
	else $vmap[$code] = $row + array('id' => ins('db_discount', $row));
}
q("UPDATE db_discount SET type = 'fixed' WHERE type = ''");

echo "== Đơn hàng\n";
// Xóa đơn hàng demo cũ để dữ liệu nhất quán
q("SET FOREIGN_KEY_CHECKS = 0");
q("DELETE FROM db_payment"); q("DELETE FROM db_orderdetail"); q("DELETE FROM db_order");
q("ALTER TABLE db_order AUTO_INCREMENT = 1"); q("ALTER TABLE db_orderdetail AUTO_INCREMENT = 1"); q("ALTER TABLE db_payment AUTO_INCREMENT = 1");
q("SET FOREIGN_KEY_CHECKS = 1");
q("UPDATE db_product SET number_buy = 0");
// Dọn khách vãng lai demo cũ (không còn đơn hàng) để chạy lại không bị trùng
q("DELETE FROM db_customer WHERE username = '' AND email LIKE 'khach%@example.com'");
q("UPDATE db_discount SET number_used = 0");

$prods = rows("SELECT p.id, p.name, p.price, p.price_sale, c.link, COALESCE(pc.link, c.link) root FROM db_product p JOIN db_category c ON c.id = p.catid LEFT JOIN db_category pc ON pc.id = c.parentid WHERE p.trash = 1 AND p.status = 1");
$byRoot = array();
foreach ($prods as $p) { $p['unit'] = (int) ($p['price_sale'] > 0 ? $p['price_sale'] : $p['price']); $byRoot[$p['root']][] = $p; }
// Sản phẩm "hot" được mua nhiều hơn
$popular = array();
foreach ($prods as $p) $popular[$p['id']] = mt_rand(1, 10) + (mt_rand(1, 100) <= 18 ? 18 : 0);
$rootWeights = array('dien-thoai' => 44, 'laptop' => 18, 'tablet' => 10, 'dong-ho' => 8, 'phu-kien' => 20);
$banks = array('NCB' => 30, 'VCB' => 14, 'TCB' => 10, 'MBBANK' => 10, 'BIDV' => 8, 'VIETINBANK' => 7, 'ACB' => 6, 'VNPAYQR' => 10, 'VISA' => 5);
$guestEmails = 0;
$buy = array();
$orderCount = 0;
$shipFee = 30000; $freeMin = 10000000;

$startDay = strtotime(date('Y-m-d', $NOW - 425 * 86400));
for ($day = $startDay; $day <= $NOW; $day += 86400) {
	$age = ($NOW - $day) / 86400;                                    // số ngày trước hôm nay
	$trend = 0.55 + (425 - $age) / 425 * 0.9;                         // tăng trưởng theo thời gian
	$m = (int) date('n', $day); $dow = (int) date('N', $day);
	$season = in_array($m, array(11, 12)) ? 1.45 : (in_array($m, array(1, 2)) ? 1.25 : ($m == 9 ? 1.2 : 1));
	$weekend = $dow >= 6 ? 1.3 : 1;
	$lambda = 0.85 * $trend * $season * $weekend;
	$n = 0; $L = exp(-$lambda); $pp = 1; do { $n++; $pp *= mt_rand() / mt_getrandmax(); } while ($pp > $L); $n--;
	for ($k = 0; $k < $n; $k++) {
		$hour = wpick(array(7 => 2, 8 => 4, 9 => 6, 10 => 8, 11 => 9, 12 => 7, 13 => 6, 14 => 6, 15 => 6, 16 => 6, 17 => 6, 18 => 7, 19 => 10, 20 => 12, 21 => 11, 22 => 7, 23 => 3, 0 => 1));
		$ts = strtotime(date('Y-m-d', $day)) + $hour * 3600 + mt_rand(0, 3599);
		if ($ts > $NOW) continue;
		$ageDays = ($NOW - $ts) / 86400;

		// Khách hàng
		if (mt_rand(1, 100) <= 72) {
			$cid = $customers[mt_rand(0, count($customers) - 1)];
			$c = one("SELECT * FROM db_customer WHERE id = $cid");
		} else {
			$name = pick($ho).' '.pick($dem).' '.pick($ten);
			$email = 'khach'.(++$guestEmails).'.'.slug(str_replace(' ', '', $name)).'@example.com';
			$cid = ins('db_customer', array('fullname' => $name, 'username' => '', 'password' => '', 'address' => mt_rand(1, 300).' '.pick($streets),
				'phone' => pick($phonePrefix).mt_rand(1000000, 9999999), 'email' => $email, 'created' => date('Y-m-d H:i:s', $ts), 'trash' => 1, 'status' => 1));
			$c = one("SELECT * FROM db_customer WHERE id = $cid");
		}
		$prov = wpick($provWeights);
		$dist = pick($districts[$prov]);

		// Sản phẩm
		$lines = array();
		$nItems = wpick(array(1 => 62, 2 => 28, 3 => 10));
		for ($j = 0; $j < $nItems; $j++) {
			$root = wpick($rootWeights);
			if (empty($byRoot[$root])) continue;
			$cand = array();
			foreach ($byRoot[$root] as $p) $cand[$p['id']] = $popular[$p['id']];
			$pid = wpick($cand);
			foreach ($byRoot[$root] as $p) if ($p['id'] == $pid) $prod = $p;
			$qty = $prod['unit'] < 1000000 ? wpick(array(1 => 70, 2 => 22, 3 => 8)) : wpick(array(1 => 93, 2 => 7));
			if (isset($lines[$pid])) $lines[$pid]['qty'] += $qty; else $lines[$pid] = array('id' => $pid, 'qty' => $qty, 'price' => (int) round($prod['unit'] * (1 + ($ageDays > 200 ? 0.04 : 0)) / 1000) * 1000);
		}
		if ( ! $lines) continue;
		$subtotal = 0; foreach ($lines as $l) $subtotal += $l['price'] * $l['qty'];
		$ship = $subtotal >= $freeMin ? 0 : $shipFee;

		// Voucher
		$coupon = 0; $vcode = NULL; $vid = NULL;
		if (mt_rand(1, 100) <= 22) {
			$codes = array_keys($vmap); shuffle($codes);
			foreach ($codes as $code) {
				$v = $vmap[$code];
				$d = date('Y-m-d', $ts);
				if ($d < $v['start_date'] || $d > $v['expiration_date'] || $subtotal < $v['payment_limit']) continue;
				$amt = $v['type'] === 'percent' ? (int) floor($subtotal * $v['discount'] / 100) : $v['discount'];
				if ($v['type'] === 'percent' && $v['max_discount'] > 0) $amt = min($amt, $v['max_discount']);
				$coupon = min($amt, $subtotal); $vcode = $code; $vid = $v['id'];
				break;
			}
		}
		$money = $subtotal + $ship - $coupon;

		// Trạng thái
		$ptype = mt_rand(1, 100) <= 46 ? 1 : 2;
		if ($ageDays > 7)       $status = wpick(array(2 => 87, 3 => 6, 4 => 7));
		elseif ($ageDays > 2.5) $status = wpick(array(2 => 50, 1 => 30, 3 => 8, 4 => 6, 0 => 6));
		else                    $status = wpick(array(0 => 55, 1 => 30, 2 => 7, 3 => 8));
		$pstatus = 0; $paidAt = NULL; $vnpFail = FALSE;
		if ($ptype === 1) {
			if (in_array($status, array(3, 4)) && mt_rand(1, 100) <= 60) { $pstatus = mt_rand(0, 1) ? 2 : 0; $vnpFail = $pstatus == 2; }
			elseif ($status === 0 && mt_rand(1, 100) <= 25) { $pstatus = mt_rand(0, 1) ? 2 : 0; $vnpFail = $pstatus == 2; }
			else { $pstatus = in_array($status, array(3, 4)) ? ($ageDays > 7 ? 4 : 3) : 1; $paidAt = date('Y-m-d H:i:s', $ts + mt_rand(60, 600)); }
		} elseif ($status === 2) { $pstatus = 1; $paidAt = date('Y-m-d H:i:s', $ts + mt_rand(1, 4) * 86400); }
		$applied = ($status === 0 || $status === 1 || $status === 2) && ! ($ptype === 1 && $pstatus !== 1) ? 1 : 0;

		$oid = ins('db_order', array(
			'orderCode' => 'DH'.date('ymd', $ts).strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4)),
			'payment_type' => $ptype, 'payment_status' => $pstatus, 'paid_at' => $paidAt, 'customerid' => $cid,
			'orderdate' => date('Y-m-d H:i:s', $ts), 'fullname' => $c['fullname'], 'phone' => $c['phone'], 'email' => $c['email'],
			'subtotal' => $subtotal, 'money' => $money, 'price_ship' => $ship, 'coupon' => $coupon, 'coupon_code' => $vcode, 'discount_id' => $vid,
			'province' => $prov, 'district' => $dist, 'address' => $c['address'] ?: mt_rand(1, 300).' '.pick($streets),
			'note' => mt_rand(1, 100) <= 15 ? pick(array('Giao giờ hành chính', 'Gọi trước khi giao', 'Giao buổi tối sau 18h', 'Xuất hóa đơn VAT công ty', 'Gói quà giúp mình')) : '',
			'trash' => 1, 'status' => $status, 'stock_applied' => $applied, 'email_sent' => 1,
			'updated_at' => date('Y-m-d H:i:s', min($NOW, $ts + mt_rand(1, 5) * 86400)),
		));
		foreach ($lines as $l) {
			ins('db_orderdetail', array('orderid' => $oid, 'productid' => $l['id'], 'count' => $l['qty'], 'price' => $l['price'], 'trash' => 1, 'status' => 1));
			if ($applied) $buy[$l['id']] = (isset($buy[$l['id']]) ? $buy[$l['id']] : 0) + $l['qty'];
		}
		if ($applied && $vid) q("UPDATE db_discount SET number_used = number_used + 1 WHERE id = $vid");

		// Giao dịch VNPAY
		if ($ptype === 1) {
			$code = one("SELECT orderCode FROM db_order WHERE id = $oid")['orderCode'];
			if ($vnpFail || ($pstatus === 1 && mt_rand(1, 100) <= 12)) {
				ins('db_payment', array('order_id' => $oid, 'txn_ref' => $code.date('His', $ts), 'amount' => $money, 'bank_code' => 'NCB', 'card_type' => 'ATM',
					'transaction_no' => '0', 'response_code' => pick(array('24', '24', '11', '51')), 'transaction_status' => '02', 'status' => 2,
					'pay_date' => date('Y-m-d H:i:s', $ts + 120), 'created_at' => date('Y-m-d H:i:s', $ts), 'updated_at' => date('Y-m-d H:i:s', $ts + 120)));
			}
			if (in_array($pstatus, array(1, 3, 4))) {
				$bank = wpick($banks);
				ins('db_payment', array('order_id' => $oid, 'txn_ref' => $code.date('His', $ts + 300), 'amount' => $money, 'bank_code' => $bank,
					'card_type' => $bank === 'VNPAYQR' ? 'QRCODE' : ($bank === 'VISA' ? 'VISA' : 'ATM'), 'transaction_no' => (string) mt_rand(14000000, 14999999),
					'response_code' => '00', 'transaction_status' => '00', 'status' => 1, 'pay_date' => $paidAt,
					'created_at' => date('Y-m-d H:i:s', $ts + 300), 'updated_at' => $paidAt));
			}
		}
		$orderCount++;
	}
}
echo "   $orderCount đơn hàng\n";

// Tồn kho: nhập đủ hàng = đã bán + tồn còn lại (một số ít sắp hết / hết hàng)
foreach ($prods as $p) {
	$sold = isset($buy[$p['id']]) ? $buy[$p['id']] : 0;
	$r = mt_rand(1, 100);
	$left = $r <= 5 ? 0 : ($r <= 15 ? mt_rand(1, 8) : mt_rand(15, 120));
	q("UPDATE db_product SET number_buy = $sold, number = ".($sold + $left)." WHERE id = ".$p['id']);
}
q("UPDATE db_product SET number = number_buy + 20 WHERE trash = 0 AND number < number_buy");

echo "== Đánh giá\n";
q("DELETE FROM db_review");
$good = array('Máy đẹp, chạy mượt, giao hàng nhanh. Rất hài lòng!', 'Hàng chính hãng, đóng gói cẩn thận, nhân viên tư vấn nhiệt tình.', 'Sản phẩm đúng mô tả, pin trâu, dùng cả ngày không lo.', 'Giá tốt hơn nhiều chỗ khác, lại còn được tặng voucher. 10 điểm!', 'Đặt sáng chiều đã nhận được hàng, shop làm ăn uy tín.', 'Thanh toán VNPAY nhanh gọn, nhận email xác nhận ngay. Sẽ ủng hộ tiếp.', 'Chất lượng hoàn thiện tốt, cầm chắc tay, màu sắc đẹp.', 'Mua tặng bố mẹ, ông bà dùng rất thích.', 'Hiệu năng ổn định, chơi game không bị nóng nhiều.', 'Lần thứ 3 mua ở shop rồi, vẫn rất hài lòng.');
$mid = array('Sản phẩm ổn trong tầm giá, giao hàng hơi chậm một chút.', 'Dùng được, nhưng hộp hơi móp do vận chuyển.', 'Máy tốt nhưng mong shop có thêm quà tặng kèm.');
$bad = array('Giao hàng trễ 2 ngày so với dự kiến, sản phẩm thì ổn.', 'Phụ kiện đi kèm hơi ít, mong shop cải thiện.');
$reviewCount = 0;
foreach ($prods as $p) {
	$n = isset($buy[$p['id']]) ? min(14, (int) ceil($buy[$p['id']] / 2.2)) : 0;
	$n = max(0, $n + mt_rand(-1, 2));
	for ($i = 0; $i < $n; $i++) {
		$rating = wpick(array(5 => 62, 4 => 26, 3 => 8, 2 => 3, 1 => 1));
		$content = $rating >= 4 ? pick($good) : ($rating == 3 ? pick($mid) : pick($bad));
		$member = mt_rand(1, 100) <= 70;
		$cid = $member ? $customers[mt_rand(0, count($customers) - 1)] : NULL;
		$name = $member ? one("SELECT fullname FROM db_customer WHERE id = $cid")['fullname'] : pick($ho).' '.pick($ten);
		ins('db_review', array('product_id' => $p['id'], 'customer_id' => $cid, 'fullname' => $name, 'rating' => $rating, 'content' => $content,
			'created_at' => date('Y-m-d H:i:s', $NOW - mt_rand(1, 380) * 86400 - mt_rand(0, 86000)), 'status' => 1));
		$reviewCount++;
	}
}
echo "   $reviewCount đánh giá\n";

echo "== Tin tức & liên hệ\n";
$posts = array(
	array('Đánh giá Galaxy Z Fold5: Bản lề Flex mới, gập phẳng hoàn toàn', 158),
	array('Top 5 laptop sinh viên đáng mua nhất mùa tựu trường 2026', 1),
	array('iPhone 15 Pro Max Titan: Có đáng nâng cấp từ iPhone 13?', 20),
	array('Mẹo chọn chuột không dây cho dân văn phòng: MX Master 3S có đáng tiền?', 17),
	array('Redmi Note 13 Pro - Ông vua phân khúc tầm trung với camera 200MP', 104),
	array('Hướng dẫn thanh toán VNPAY khi mua hàng online an toàn, nhanh chóng', 122),
);
foreach ($posts as $i => $p) {
	$alias = slug($p[0]);
	if (one("SELECT id FROM db_content WHERE alias = '".esc($alias)."'")) continue;
	$file = 'post-'.img($p[1]);
	@copy($ROOT.'/public/images/products/'.img($p[1]), $ROOT.'/public/images/posts/'.$file);
	$t = date('Y-m-d H:i:s', $NOW - ($i * 9 + 2) * 86400);
	$intro = 'Cùng '.'Mobile Shop'.' tìm hiểu chi tiết: '.$p[0].'. Những điểm nổi bật, ưu nhược điểm và lời khuyên khi chọn mua.';
	$full = '<p>'.$intro.'</p><h3>Thiết kế & trải nghiệm</h3><p>Sản phẩm sở hữu thiết kế hiện đại, hoàn thiện chắc chắn và mang lại cảm giác cao cấp khi cầm nắm. Các chi tiết được gia công tỉ mỉ, phù hợp nhiều đối tượng người dùng.</p><h3>Hiệu năng</h3><p>Cấu hình mạnh mẽ giúp xử lý mượt mà các tác vụ hằng ngày lẫn công việc nặng. Thời lượng pin ấn tượng, hỗ trợ sạc nhanh tiện lợi.</p><h3>Có nên mua?</h3><p>Nếu bạn đang tìm kiếm một sản phẩm cân bằng giữa giá thành và chất lượng, đây là lựa chọn rất đáng cân nhắc. Đặt hàng ngay hôm nay để nhận ưu đãi và voucher giảm giá hấp dẫn!</p>';
	ins('db_content', array('title' => $p[0], 'alias' => $alias, 'introtext' => $intro, 'fulltext' => $full, 'img' => $file,
		'created' => $t, 'created_by' => 'Admin', 'modified' => $t, 'modified_by' => 'Admin', 'trash' => 1, 'status' => 1));
}
$msgs = array(array('Hỏi về trả góp', 'Shop có hỗ trợ trả góp 0% cho iPhone 15 Pro Max không ạ?'), array('Bảo hành laptop', 'Laptop Lenovo mua tháng trước bị lỗi bàn phím, bảo hành ở đâu?'), array('Đổi màu sản phẩm', 'Mình muốn đổi đơn hàng sang màu khác được không?'), array('Hợp tác đại lý', 'Bên mình muốn nhập sỉ phụ kiện, xin báo giá.'), array('Góp ý website', 'Website dễ dùng, thanh toán VNPAY nhanh. Mong có thêm so sánh sản phẩm.'));
foreach ($msgs as $i => $m) {
	if (one("SELECT id FROM db_contact WHERE title = '".esc($m[0])."'")) continue;
	$name = pick($ho).' '.pick($dem).' '.pick($ten);
	ins('db_contact', array('title' => $m[0], 'content' => $m[1], 'fullname' => $name, 'phone' => pick($phonePrefix).mt_rand(1000000, 9999999),
		'email' => slug(str_replace(' ', '', $name)).'@example.com', 'created_at' => date('Y-m-d H:i:s', $NOW - $i * 2 * 86400), 'status' => $i > 2 ? 1 : 0, 'trash' => 1));
}
q("UPDATE db_config SET priceShip = '30000', free_ship_min = 10000000, title = 'Mobile Shop', description = 'Điện thoại, laptop, tablet chính hãng'");

echo "\nHOÀN TẤT.\n";
foreach (array('db_product' => 'trash = 1', 'db_customer' => 'trash = 1', 'db_order' => '1', 'db_payment' => '1', 'db_review' => '1', 'db_discount' => 'trash = 1') as $t => $w) {
	echo str_pad($t, 14).': '.one("SELECT COUNT(*) n FROM $t WHERE $w")['n']."\n";
}
