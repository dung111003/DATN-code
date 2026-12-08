/* Mobile Shop - script dùng chung phía khách hàng */
(function ($) {
	'use strict';

	var MS = window.MS = {};

	MS.url = function (path) { return (window.BASE_URL || '/') + path.replace(/^\//, ''); };

	MS.money = function (n) {
		return (Math.round(n) || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '₫';
	};

	/* ---------- Toast ---------- */
	MS.toast = function (message, type) {
		type = type || 'success';
		var icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
		var $t = $('<div class="ms-toast ms-toast--' + type + '"><i class="fa ' + (icons[type] || icons.info) + '"></i><span></span><button type="button" aria-label="Đóng">&times;</button></div>');
		$t.find('span').text(message);
		$('#ms-toasts').append($t);
		setTimeout(function () { $t.addClass('show'); }, 10);
		var close = function () { $t.removeClass('show'); setTimeout(function () { $t.remove(); }, 300); };
		$t.find('button').on('click', close);
		setTimeout(close, 3800);
	};

	/* ---------- Header giỏ hàng ---------- */
	MS.updateHeader = function (data) {
		if (!data) return;
		if (data.count !== undefined) {
			$('[data-cart-count]').text(data.count).addClass('bump');
			setTimeout(function () { $('[data-cart-count]').removeClass('bump'); }, 400);
		}
		if (data.subtotal !== undefined) $('[data-cart-total]').text(MS.money(data.subtotal));
	};

	MS.post = function (path, data) {
		return $.ajax({ url: MS.url(path), type: 'POST', dataType: 'json', data: data || {} });
	};

	MS.addToCart = function (id, qty, buyNow) {
		return MS.post('sanpham/addcart', { id: id, qty: qty || 1 }).done(function (res) {
			MS.updateHeader(res);
			if (res.ok && buyNow) { window.location.href = MS.url('gio-hang'); return; }
			MS.toast(res.message, res.ok ? 'success' : 'error');
		}).fail(function () { MS.toast('Có lỗi xảy ra, vui lòng thử lại.', 'error'); });
	};

	$(document).on('click', '[data-add-cart]', function (e) {
		e.preventDefault();
		var $b = $(this), id = $b.data('add-cart');
		var qty = parseInt($($b.data('qty-input') || '#detail-qty').val(), 10) || 1;
		if (!$b.data('qty-input') && !$b.closest('.ms-buybox').length) qty = 1;
		$b.addClass('loading');
		MS.addToCart(id, qty, $b.is('[data-buy-now]')).always(function () { $b.removeClass('loading'); });
	});

	/* ---------- Stepper số lượng ---------- */
	$(document).on('click', '.ms-qty button', function () {
		var $in = $(this).siblings('input'), v = parseInt($in.val(), 10) || 1;
		var max = parseInt($in.attr('max'), 10) || 999;
		v = $(this).data('step') === 'up' ? v + 1 : v - 1;
		v = Math.max(1, Math.min(max, v));
		$in.val(v).trigger('change');
	});

	/* ---------- Trang giỏ hàng ---------- */
	var timer;
	$(document).on('change', '[data-cart-qty]', function () {
		var $in = $(this), id = $in.data('cart-qty');
		clearTimeout(timer);
		timer = setTimeout(function () {
			MS.post('sanpham/update', { id: id, sl: $in.val() }).done(function (res) {
				MS.toast(res.message, res.ok ? 'success' : 'warning');
				MS.refreshCart(res);
			});
		}, 250);
	});

	$(document).on('click', '[data-cart-remove]', function (e) {
		e.preventDefault();
		var id = $(this).data('cart-remove'), $row = $(this).closest('.ms-cart-item');
		if (!window.confirm('Xóa sản phẩm này khỏi giỏ hàng?')) return;
		MS.post('sanpham/remove', { id: id }).done(function (res) {
			$row.slideUp(200, function () { $row.remove(); });
			MS.toast(res.message, 'success');
			MS.refreshCart(res);
		});
	});

	MS.refreshCart = function (res) {
		MS.updateHeader(res);
		if (res.count === 0) { window.location.reload(); return; }
		if (!res.items) return;
		$.each(res.items, function (id, it) {
			var $row = $('.ms-cart-item[data-id="' + id + '"]');
			$row.find('[data-line-total]').text(MS.money(it.line_total));
			$row.find('[data-cart-qty]').val(it.qty);
			$row.toggleClass('is-warning', it.not_enough);
		});
		$('[data-sum-subtotal]').text(MS.money(res.subtotal));
		$('[data-sum-shipping]').html(res.shipping > 0 ? MS.money(res.shipping) : '<span class="text-free">Miễn phí</span>');
		$('[data-sum-discount]').text('−' + MS.money(res.discount));
		$('[data-sum-discount-row]').toggle(res.discount > 0);
		$('[data-sum-total]').text(MS.money(res.total));
		$('[data-checkout-btn]').toggleClass('disabled', !!res.stock_problem).attr('aria-disabled', !!res.stock_problem);
		$('[data-stock-alert]').toggle(!!res.stock_problem);
		if (res.free_ship_left !== undefined) {
			$('[data-freeship-left]').text(MS.money(res.free_ship_left));
			$('[data-freeship-bar]').css('width', res.free_ship_percent + '%');
			$('[data-freeship-msg]').toggle(res.free_ship_left > 0);
			$('[data-freeship-ok]').toggle(res.free_ship_left <= 0);
		}
	};

	/* ---------- Voucher ---------- */
	MS.applyCoupon = function (code) {
		return MS.post('giohang/coupon', { code: code }).done(function (res) {
			MS.toast(res.message, res.ok ? 'success' : 'error');
			if (res.ok) setTimeout(function () { window.location.reload(); }, 600);
			else $('#coupon-msg').html('<span class="text-danger">' + $('<div>').text(res.message).html() + '</span>');
		});
	};
	$(document).on('submit', '#coupon-form', function (e) { e.preventDefault(); MS.applyCoupon($('#coupon-code').val()); });
	$(document).on('click', '[data-apply-coupon]', function () { MS.applyCoupon($(this).data('apply-coupon')); });
	$(document).on('click', '[data-remove-coupon]', function () {
		MS.post('giohang/removecoupon').done(function () { window.location.reload(); });
	});

	/* ---------- Tỉnh / Huyện ---------- */
	$(document).on('change', '#province', function () {
		var $d = $('#district');
		$d.html('<option value="">Đang tải...</option>');
		MS.post('giohang/district', { provinceid: $(this).val() }).done(function (html) { $d.html(html); });
	});

	/* ---------- Bộ lọc mobile ---------- */
	$(document).on('click', '[data-toggle-filter]', function () { $('body').toggleClass('ms-filter-open'); });

	/* ---------- Nút lên đầu trang ---------- */
	$(window).on('scroll', function () { $('.ms-totop').toggleClass('show', $(this).scrollTop() > 500); });

	/* ---------- Carousel ---------- */
	$(function () {
		if ($.fn.owlCarousel) {
			$('.ms-owl').owlCarousel({ loop: false, margin: 14, nav: true, dots: false, navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
				responsive: { 0: { items: 2 }, 600: { items: 3 }, 992: { items: 4 }, 1200: { items: 5 } } });
			$('.ms-hero-owl').owlCarousel({ items: 1, loop: true, autoplay: true, autoplayTimeout: 4500, dots: true, nav: false });
		}
	});
})(jQuery);
