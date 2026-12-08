<?php
/** @var array $row @var array $images @var array $reviews @var array $summary @var array $related */
$price = (int) $row['final_price'];
$orig = (int) $row['price'];
$stock = max(0, (int) $row['stock']);
$customer = $this->session->userdata('sessionKhachHang');
?>
<section class="ms-detail">
	<div class="container">
		<ol class="ms-breadcrumb">
			<li><a href="<?php echo base_url(); ?>"><i class="fa fa-home"></i> Trang chủ</a></li>
			<?php if ($parent): ?><li><a href="san-pham/<?php echo e($parent['link']); ?>"><?php echo e($parent['name']); ?></a></li><?php endif; ?>
			<?php if ($row['category_link']): ?><li><a href="san-pham/<?php echo e($row['category_link']); ?>"><?php echo e($row['category_name']); ?></a></li><?php endif; ?>
			<li class="active"><?php echo e($row['name']); ?></li>
		</ol>

		<div class="ms-detail__top">
			<!-- GALLERY -->
			<div class="ms-gallery">
				<div class="ms-gallery__main">
					<img id="ms-main-img" src="<?php echo e(product_img($images ? $images[0] : $row['avatar'])); ?>" alt="<?php echo e($row['name']); ?>">
					<?php if ((int) $row['sale'] > 0 && $price < $orig): ?><span class="ms-card__badge ms-card__badge--lg">-<?php echo (int) $row['sale']; ?>%</span><?php endif; ?>
				</div>
				<?php if (count($images) > 1): ?>
				<div class="ms-gallery__thumbs">
					<?php foreach ($images as $i => $img): ?>
						<button type="button" class="<?php echo $i === 0 ? 'active' : ''; ?>" onclick="document.getElementById('ms-main-img').src=this.querySelector('img').src;$(this).addClass('active').siblings().removeClass('active')">
							<img src="<?php echo e(product_img($img)); ?>" alt="">
						</button>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>

			<!-- INFO -->
			<div class="ms-buybox">
				<?php if ($row['category_name']): ?><a class="ms-tag" href="san-pham/<?php echo e($row['category_link']); ?>"><?php echo e($row['category_name']); ?></a><?php endif; ?>
				<h1><?php echo e($row['name']); ?></h1>
				<div class="ms-buybox__meta">
					<a href="#reviews" class="ms-stars"><?php for ($i = 1; $i <= 5; $i++) echo '<i class="fa fa-star'.($i <= round($summary['avg']) ? '' : ' off').'"></i>'; ?></a>
					<span><strong><?php echo $summary['total'] ? number_format($summary['avg'], 1) : '—'; ?></strong> (<?php echo (int) $summary['total']; ?> đánh giá)</span>
					<span class="sep">|</span>
					<span>Đã bán <strong><?php echo (int) $row['number_buy']; ?></strong></span>
					<?php if ($row['producer_name']): ?><span class="sep hidden-xs">|</span><span class="hidden-xs">NCC: <?php echo e($row['producer_name']); ?></span><?php endif; ?>
				</div>

				<div class="ms-pricebox">
					<strong><?php echo money($price); ?></strong>
					<?php if ($orig > $price): ?>
						<del><?php echo money($orig); ?></del>
						<span class="ms-save">Tiết kiệm <?php echo money($orig - $price); ?></span>
					<?php endif; ?>
				</div>

				<?php
				// Mô tả ngắn: gộp các dòng "Nhãn:" với giá trị phía sau, hiển thị dạng thông số gọn
				$lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', html_entity_decode(strip_tags(str_replace(array('<br>', '<br/>', '<br />', '</p>'), "
", $row['sortDesc'])), ENT_QUOTES, 'UTF-8')))));
				$specs = array();
				for ($i = 0; $i < count($lines); $i++) {
					if (substr($lines[$i], -1) === ':' && isset($lines[$i + 1])) { $specs[] = array(rtrim($lines[$i], ':'), $lines[$i + 1]); $i++; }
					else $specs[] = array('', $lines[$i]);
				}
				?>
				<?php if ($specs): ?>
					<ul class="ms-specs">
						<?php foreach (array_slice($specs, 0, 8) as $sp): ?><li><?php if ($sp[0]): ?><span><?php echo e($sp[0]); ?></span><?php endif; ?><b><?php echo e($sp[1]); ?></b></li><?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<div class="ms-promo">
					<div class="ms-promo__title"><i class="fa fa-gift"></i> Ưu đãi khi mua hàng</div>
					<ul>
						<li><i class="fa fa-check-circle"></i> Miễn phí giao hàng cho đơn từ <?php echo money($this->shopcart->free_ship_min()); ?></li>
						<li><i class="fa fa-check-circle"></i> Thanh toán VNPAY: hỗ trợ ATM nội địa, Visa/Master, QR Pay</li>
						<li><i class="fa fa-check-circle"></i> Bảo hành chính hãng 12 tháng, 1 đổi 1 trong 30 ngày nếu lỗi NSX</li>
						<li><i class="fa fa-check-circle"></i> Nhập mã voucher ở bước thanh toán để được giảm thêm</li>
					</ul>
				</div>

				<div class="ms-stock <?php echo $stock > 0 ? ($stock <= 10 ? 'low' : 'ok') : 'out'; ?>">
					<?php if ($stock <= 0): ?><i class="fa fa-times-circle"></i> Tạm hết hàng
					<?php elseif ($stock <= 10): ?><i class="fa fa-exclamation-circle"></i> Chỉ còn <strong><?php echo $stock; ?></strong> sản phẩm
					<?php else: ?><i class="fa fa-check-circle"></i> Còn hàng (<?php echo $stock; ?> sản phẩm)<?php endif; ?>
				</div>

				<?php if ($stock > 0): ?>
				<div class="ms-buybox__actions">
					<div class="ms-qty">
						<button type="button" data-step="down" aria-label="Giảm">−</button>
						<input type="number" id="detail-qty" value="1" min="1" max="<?php echo $stock; ?>">
						<button type="button" data-step="up" aria-label="Tăng">+</button>
					</div>
					<button type="button" class="ms-btn ms-btn--outline ms-btn--lg" data-add-cart="<?php echo (int) $row['id']; ?>" data-qty-input="#detail-qty"><i class="fa fa-cart-plus"></i> Thêm vào giỏ</button>
					<button type="button" class="ms-btn ms-btn--lg" data-add-cart="<?php echo (int) $row['id']; ?>" data-qty-input="#detail-qty" data-buy-now><strong>MUA NGAY</strong></button>
				</div>
				<?php else: ?>
					<a href="lien-he" class="ms-btn ms-btn--ghost ms-btn--lg"><i class="fa fa-bell"></i> Liên hệ khi có hàng</a>
				<?php endif; ?>

				<div class="ms-policies">
					<div><i class="fa fa-shield"></i><span>Hàng chính hãng<br><small>Nguyên hộp, đủ phụ kiện</small></span></div>
					<div><i class="fa fa-truck"></i><span>Giao nhanh 2h<br><small>Nội thành TP lớn</small></span></div>
					<div><i class="fa fa-refresh"></i><span>Đổi trả 30 ngày<br><small>Lỗi do nhà sản xuất</small></span></div>
				</div>
			</div>
		</div>

		<!-- MÔ TẢ + ĐÁNH GIÁ -->
		<div class="ms-detail__bottom">
			<div class="ms-panel ms-detail__desc">
				<h2 class="ms-panel__title">Đặc điểm nổi bật</h2>
				<div class="ms-richtext" id="ms-richtext">
					<?php echo $row['detail'] ? $row['detail'] : '<p class="ms-muted">Đang cập nhật nội dung mô tả.</p>'; ?>
				</div>
				<button type="button" class="ms-btn ms-btn--ghost ms-readmore" onclick="$('#ms-richtext').toggleClass('open');$(this).text($('#ms-richtext').hasClass('open')?'Thu gọn':'Xem thêm');">Xem thêm</button>
			</div>

			<div class="ms-panel" id="reviews">
				<h2 class="ms-panel__title">Đánh giá sản phẩm</h2>
				<div class="ms-rating-summary">
					<div class="ms-rating-summary__score">
						<strong><?php echo $summary['total'] ? number_format($summary['avg'], 1) : '0.0'; ?></strong><span>/5</span>
						<div class="ms-stars"><?php for ($i = 1; $i <= 5; $i++) echo '<i class="fa fa-star'.($i <= round($summary['avg']) ? '' : ' off').'"></i>'; ?></div>
						<small><?php echo (int) $summary['total']; ?> lượt đánh giá</small>
					</div>
					<div class="ms-rating-summary__bars">
						<?php foreach ($summary['dist'] as $star => $n): $pct = $summary['total'] ? round($n * 100 / $summary['total']) : 0; ?>
							<div><span><?php echo $star; ?> <i class="fa fa-star"></i></span><div class="bar"><i style="width:<?php echo $pct; ?>%"></i></div><em><?php echo $n; ?></em></div>
						<?php endforeach; ?>
					</div>
				</div>

				<form class="ms-review-form" method="post" action="danh-gia">
					<input type="hidden" name="product_id" value="<?php echo (int) $row['id']; ?>">
					<div class="ms-review-form__stars">
						<span>Bạn chấm sản phẩm này bao nhiêu sao?</span>
						<div class="ms-star-input">
							<?php for ($i = 5; $i >= 1; $i--): ?>
								<input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" <?php echo $i === 5 ? 'checked' : ''; ?>><label for="star<?php echo $i; ?>" title="<?php echo $i; ?> sao"><i class="fa fa-star"></i></label>
							<?php endfor; ?>
						</div>
					</div>
					<?php if ( ! $customer): ?>
						<input type="text" name="fullname" class="form-control" placeholder="Họ và tên của bạn *" required maxlength="100">
					<?php endif; ?>
					<textarea name="content" class="form-control" rows="3" placeholder="Chia sẻ cảm nhận của bạn về sản phẩm (tối thiểu 5 ký tự) *" required minlength="5"></textarea>
					<button type="submit" class="ms-btn"><i class="fa fa-paper-plane"></i> Gửi đánh giá</button>
				</form>

				<div class="ms-reviews">
					<?php if (empty($reviews)): ?>
						<p class="ms-muted text-center">Chưa có đánh giá nào. Hãy là người đầu tiên đánh giá sản phẩm này!</p>
					<?php endif; ?>
					<?php foreach ($reviews as $r): ?>
						<div class="ms-review">
							<div class="ms-avatar"><?php echo e(mb_strtoupper(mb_substr(trim($r['fullname']), 0, 1))); ?></div>
							<div class="ms-review__body">
								<div class="ms-review__head">
									<strong><?php echo e($r['fullname']); ?></strong>
									<?php if ($r['customer_id']): ?><span class="ms-verified"><i class="fa fa-check-circle"></i> Thành viên</span><?php endif; ?>
									<span class="ms-muted"><?php echo vn_date($r['created_at']); ?></span>
								</div>
								<div class="ms-stars ms-stars--sm"><?php for ($i = 1; $i <= 5; $i++) echo '<i class="fa fa-star'.($i <= $r['rating'] ? '' : ' off').'"></i>'; ?></div>
								<p><?php echo nl2br(e($r['content'])); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<?php if ($related): ?>
		<div class="ms-section">
			<div class="ms-section__head"><h2>Sản phẩm tương tự</h2><a href="san-pham/<?php echo e($row['category_link']); ?>">Xem tất cả <i class="fa fa-angle-right"></i></a></div>
			<div class="owl-carousel ms-owl">
				<?php foreach ($related as $p) $this->load->view('frontend/modules/product_card', array('p' => $p)); ?>
			</div>
		</div>
		<?php endif; ?>
	</div>
</section>
