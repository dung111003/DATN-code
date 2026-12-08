-- =====================================================================
--  Nâng cấp CSDL db_shop: voucher %/tiền, thanh toán VNPAY, email,
--  đánh giá sản phẩm, tồn kho và các trường mặc định tránh NULL.
--  Chạy 1 lần:  mysql -uroot db_shop < database/01_upgrade_schema.sql
-- =====================================================================
SET NAMES utf8;

-- ---------- Sản phẩm: bỏ NULL, thêm giá trị mặc định ----------
UPDATE db_product SET sale = 0 WHERE sale IS NULL;
ALTER TABLE db_product
  MODIFY `avatar` varchar(255) CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `img` varchar(1000) CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `sortDesc` text CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `detail` text CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `producer` int(11) NOT NULL DEFAULT 0,
  MODIFY `number` int(11) NOT NULL DEFAULT 0,
  MODIFY `number_buy` int(11) NOT NULL DEFAULT 0,
  MODIFY `sale` int(3) NOT NULL DEFAULT 0,
  MODIFY `price` int(11) NOT NULL DEFAULT 0,
  MODIFY `price_sale` int(11) NOT NULL DEFAULT 0;

-- ---------- Voucher: loại giảm theo % (có mức tối đa) hoặc số tiền ----------
ALTER TABLE db_discount
  ADD COLUMN `type` varchar(10) NOT NULL DEFAULT 'fixed' COMMENT 'fixed = giảm số tiền, percent = giảm theo %' AFTER `code`,
  ADD COLUMN `max_discount` int(11) NOT NULL DEFAULT 0 COMMENT 'Giảm tối đa (chỉ áp dụng cho loại %), 0 = không giới hạn' AFTER `discount`,
  ADD COLUMN `start_date` date NULL DEFAULT NULL COMMENT 'Ngày bắt đầu hiệu lực' AFTER `number_used`,
  MODIFY `discount` int(11) NOT NULL DEFAULT 0 COMMENT 'Số tiền giảm hoặc % giảm',
  MODIFY `limit_number` int(11) NOT NULL DEFAULT 1,
  MODIFY `number_used` int(11) NOT NULL DEFAULT 0,
  MODIFY `payment_limit` int(11) NOT NULL DEFAULT 0 COMMENT 'Giá trị đơn hàng tối thiểu',
  MODIFY `description` varchar(255) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  MODIFY `orders` int(11) NOT NULL DEFAULT 1 COMMENT '1 = admin tạo, 0 = tự động khi đăng ký',
  MODIFY `trash` int(1) NOT NULL DEFAULT 1,
  MODIFY `status` int(1) NOT NULL DEFAULT 1;

-- ---------- Đơn hàng: thanh toán, voucher, email ----------
ALTER TABLE db_order
  MODIFY `orderCode` varchar(20) CHARACTER SET utf8 NOT NULL,
  MODIFY `customerid` int(11) NOT NULL DEFAULT 0,
  MODIFY `coupon` int(11) NOT NULL DEFAULT 0,
  MODIFY `price_ship` int(11) NOT NULL DEFAULT 0,
  ADD COLUMN `email` varchar(100) CHARACTER SET utf8 NOT NULL DEFAULT '' AFTER `phone`,
  ADD COLUMN `subtotal` int(12) NOT NULL DEFAULT 0 COMMENT 'Tiền hàng trước phí ship và giảm giá' AFTER `email`,
  ADD COLUMN `coupon_code` varchar(50) CHARACTER SET utf8 NULL DEFAULT NULL AFTER `coupon`,
  ADD COLUMN `discount_id` int(11) NULL DEFAULT NULL AFTER `coupon_code`,
  ADD COLUMN `note` varchar(500) CHARACTER SET utf8 NOT NULL DEFAULT '' AFTER `address`,
  ADD COLUMN `payment_status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 chưa thanh toán, 1 đã thanh toán, 2 thanh toán thất bại, 3 đã hoàn tiền' AFTER `payment_type`,
  ADD COLUMN `paid_at` datetime NULL DEFAULT NULL AFTER `payment_status`,
  ADD COLUMN `stock_applied` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = đã trừ kho + tính lượt voucher' AFTER `status`,
  ADD COLUMN `email_sent` tinyint(1) NOT NULL DEFAULT 0 AFTER `stock_applied`,
  ADD COLUMN `updated_at` datetime NULL DEFAULT NULL AFTER `email_sent`,
  ADD INDEX `idx_orderdate` (`orderdate`),
  ADD INDEX `idx_ordercode` (`orderCode`);

-- Dữ liệu cũ: đơn đã giao coi như đã thanh toán, đơn chưa hủy coi như đã giữ kho
UPDATE db_order SET payment_status = 1, paid_at = orderdate WHERE status = 2;
UPDATE db_order SET stock_applied = 1 WHERE status IN (0,1,2);
UPDATE db_order o SET subtotal = (SELECT COALESCE(SUM(d.price*d.count),0) FROM db_orderdetail d WHERE d.orderid = o.id);
UPDATE db_order o JOIN db_customer c ON c.id = o.customerid SET o.email = c.email WHERE o.email = '';

-- ---------- Giao dịch thanh toán (VNPAY) ----------
CREATE TABLE IF NOT EXISTS db_payment (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `method` varchar(20) NOT NULL DEFAULT 'vnpay',
  `txn_ref` varchar(50) NOT NULL,
  `amount` bigint(20) NOT NULL DEFAULT 0,
  `bank_code` varchar(30) NULL DEFAULT NULL,
  `card_type` varchar(30) NULL DEFAULT NULL,
  `transaction_no` varchar(50) NULL DEFAULT NULL,
  `response_code` varchar(10) NULL DEFAULT NULL,
  `transaction_status` varchar(10) NULL DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 đang chờ, 1 thành công, 2 thất bại',
  `pay_date` datetime NULL DEFAULT NULL,
  `raw_data` text NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_txn_ref` (`txn_ref`),
  KEY `idx_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ---------- Đánh giá sản phẩm ----------
CREATE TABLE IF NOT EXISTS db_review (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `customer_id` int(11) NULL DEFAULT NULL,
  `fullname` varchar(100) NOT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 5,
  `content` text NOT NULL,
  `created_at` datetime NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ---------- Khách hàng: mặc định + token quên mật khẩu ----------
ALTER TABLE db_customer
  MODIFY `username` varchar(100) CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `password` varchar(32) CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `address` varchar(255) CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `phone` varchar(13) CHARACTER SET utf8 NOT NULL DEFAULT '',
  MODIFY `email` varchar(100) CHARACTER SET utf8 NOT NULL DEFAULT '',
  ADD COLUMN `reset_token` varchar(64) NULL DEFAULT NULL,
  ADD COLUMN `reset_expires` datetime NULL DEFAULT NULL;

-- ---------- Cấu hình: miễn phí ship ----------
ALTER TABLE db_config
  ADD COLUMN `free_ship_min` int(11) NOT NULL DEFAULT 10000000 COMMENT 'Đơn từ mức này được miễn phí vận chuyển';
