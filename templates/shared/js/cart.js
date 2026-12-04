function escapeHtml(text) {
	return $('<div>').text(text).html();
}

function cartT(key) {
	var i18n = window.cartI18n || {};

	return i18n[key] || key;
}

function cartLineDetails(item, className) {
	return [item.variation_label, item.personalization_label].filter(Boolean).map(function (label) {
		return '<p class="' + className + '">' + escapeHtml(label) + '</p>';
	}).join('');
}

function showCart() {
	hideCartAdded();
	$('#cartOverlay, #cartPanel').addClass('show');
	$('#cartOverlay').attr('aria-hidden', 'false');
	$('body').addClass('cart-modal-open');
}

function hideCart() {
	$('#cartOverlay, #cartPanel').removeClass('show');
	$('#cartOverlay').attr('aria-hidden', 'true');
	if (!$('#cartAddedModal').hasClass('show')) {
		$('body').removeClass('cart-modal-open');
	}
}

function showCartAdded(data, idProduct, idVariation) {
	hideCart();

	var items = data.items || [];
	var item = null;
	var i;
	var pid = parseInt(idProduct, 10) || 0;
	var vid = parseInt(idVariation, 10) || 0;

	for (i = 0; i < items.length; i++) {
		if (parseInt(items[i].id_product, 10) === pid && (parseInt(items[i].id_variation, 10) || 0) === vid) {
			item = items[i];
			break;
		}
	}
	if (!item && items.length) {
		item = items[items.length - 1];
	}

	var count = data.count || 0;
	var countTpl = cartT('cartItemsCount') || 'There are %d items in your cart.';
	var label = cartT('productLabel') || 'Product';
	var name = item ? item.product_name : '';
	var price = item ? (item.price_formatted || '') : '';
	var image = item ? (item.image_url || '') : '';

	$('.sm-cart-added__lead').text(cartT('productAddedLead'));
	$('#cartAddedName').text(label + ': ' + name);
	$('#cartAddedPrice').text(price);
	$('#cartAddedImage').attr('src', image).attr('alt', name);
	$('#cartAddedCount').text(countTpl.replace('%d', String(count)));
	$('#cartAddedGoCart').text(cartT('goToCart'));
	$('#cartAddedContinue').text(cartT('continueShopping'));

	$('#cartAddedModal').prop('hidden', false).addClass('show');
	$('#cartAddedOverlay').addClass('show').attr('aria-hidden', 'false');
	$('body').addClass('cart-modal-open');
}

function hideCartAdded() {
	$('#cartAddedModal').removeClass('show').prop('hidden', true);
	$('#cartAddedOverlay').removeClass('show').attr('aria-hidden', 'true');
	if (!$('#cartPanel').hasClass('show')) {
		$('body').removeClass('cart-modal-open');
	}
}

function renderCartItems(items) {
	if (!items || !items.length) {
		return (
			'<div class="sm-cart-empty">' +
				'<svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>' +
				'<p>' + escapeHtml(cartT('empty')) + '</p>' +
				'<a href="' + domain + '" class="sm-cart-btn sm-cart-btn--primary">' + escapeHtml(cartT('startShopping')) + '</a>' +
			'</div>'
		);
	}

	return items.map(function (item) {
		var cartKey = item.cart_key || '';
		var qtyStep = item.qty_step || 1;
		var qtyText = (item.sale_unit === 'm2')
			? (Math.round(parseFloat(item.qty) * 1000) / 1000).toString()
			: item.qty;
		return (
			'<div class="sm-cart-item cart-item" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '" data-cart-key="' + escapeHtml(cartKey) + '" data-max-qty="' + (item.max_qty || item.stock || 99) + '" data-qty-step="' + qtyStep + '">' +
				'<a href="' + item.url + '" class="sm-cart-item__thumb cart-item-image">' +
					'<img src="' + item.image_url + '" alt="' + escapeHtml(item.product_name) + '">' +
				'</a>' +
				'<div class="sm-cart-item__content cart-item-info">' +
					'<div class="sm-cart-item__top">' +
						'<div class="sm-cart-item__details">' +
							'<a href="' + item.url + '" class="sm-cart-item__name cart-item-name">' + escapeHtml(item.product_name) + '</a>' +
							cartLineDetails(item, 'small text-muted mb-0') +
					'<button type="button" class="sm-cart-item__remove cart-remove-btn" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '" data-cart-key="' + escapeHtml(cartKey) + '" aria-label="' + escapeHtml(cartT('remove')) + '">' +
						'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m-11 0 1 14h10l1-14M10 11v6m4-6v6"/></svg>' +
							'</button>' +
						'</div>' +
						'<div class="sm-cart-item__price cart-item-price">' + item.price_formatted + '</div>' +
					'</div>' +
					'<div class="sm-cart-item__bottom">' +
						'<span class="sm-cart-item__line cart-item-total">' + escapeHtml(cartT('total')) + ': ' + item.line_total_formatted + '</span>' +
						'<div class="sm-cart-item__qty cart-item-actions">' +
							'<button type="button" class="cart-qty-btn" data-action="decrease" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '" data-cart-key="' + escapeHtml(cartKey) + '" aria-label="' + escapeHtml(cartT('decrease')) + '">-</button>' +
							'<span class="cart-qty-value">' + qtyText + '</span>' +
							'<button type="button" class="cart-qty-btn" data-action="increase" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '" data-cart-key="' + escapeHtml(cartKey) + '" aria-label="' + escapeHtml(cartT('increase')) + '">+</button>' +
						'</div>' +
					'</div>' +
				'</div>' +
			'</div>'
		);
	}).join('');
}

function renderCartPageItems(items) {
	if (!items || !items.length) {
		return '';
	}

	return items.map(function (item) {
		return (
			'<article class="prime-cart-card cart-item" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '" data-cart-key="' + escapeHtml(item.cart_key || '') + '" data-qty-step="' + (item.qty_step || 1) + '" data-max-qty="' + (item.max_qty || item.stock || 99) + '">' +
				'<a href="' + item.url + '" class="prime-cart-card__thumb cart-item-image">' +
					'<img src="' + item.image_url + '" alt="' + escapeHtml(item.product_name) + '">' +
				'</a>' +
				'<div class="prime-cart-card__body cart-item-info">' +
					'<a href="' + item.url + '" class="prime-cart-card__name cart-item-name">' + escapeHtml(item.product_name) + '</a>' +
					cartLineDetails(item, 'prime-cart-card__meta') +
					'<div class="prime-cart-card__unit cart-item-price">' + item.price_formatted + '</div>' +
					'<div class="prime-cart-card__actions cart-item-actions">' +
						'<div class="prime-cart-qty">' +
							'<button type="button" class="cart-qty-btn" data-action="decrease" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '" aria-label="' + escapeHtml(cartT('decrease')) + '">−</button>' +
							'<span class="cart-qty-value">' + item.qty + '</span>' +
							'<button type="button" class="cart-qty-btn" data-action="increase" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '" aria-label="' + escapeHtml(cartT('increase')) + '">+</button>' +
						'</div>' +
						'<button type="button" class="prime-cart-card__remove cart-remove-btn" data-id="' + item.id_product + '" data-variation="' + (item.id_variation || 0) + '">' + escapeHtml(cartT('remove')) + '</button>' +
					'</div>' +
				'</div>' +
				'<div class="prime-cart-card__total cart-item-total">' +
					'<span class="prime-cart-card__total-label">' + escapeHtml(cartT('total')) + '</span>' +
					'<strong>' + item.line_total_formatted + '</strong>' +
				'</div>' +
			'</article>'
		);
	}).join('');
}

function updateCartUI(data) {
	var count = data.count || 0;
	$('#cartPanelCount').text('(' + count + ')');

	if ($('#cartPageList').length) {
		if (!data.items || !data.items.length) {
			location.reload();
			return;
		}
		$('#cartPageList').html(renderCartPageItems(data.items));
	}

	if ($('#cartBody').length) {
		$('#cartBody').html(renderCartItems(data.items));
	}

	$('#cartSubtotal, #cartPageSubtotal').text(data.subtotal_formatted || data.total_formatted || '');
	var $promoLines = $('#cartPromotionLines');
	if ($promoLines.length) {
		if (data.promotion_lines && data.promotion_lines.length) {
			$promoLines.html(data.promotion_lines.map(function (line) {
				return '<div class="prime-cart-summary__row prime-cart-summary__row--promo"><span>' +
					$('<div>').text(line.name || '').html() +
					'</span><span>-' + (line.discount_formatted || '') + '</span></div>';
			}).join(''));
		} else if ((data.promotion_discount || 0) > 0) {
			$promoLines.html(
				'<div class="prime-cart-summary__row prime-cart-summary__row--promo"><span>' +
				$('<div>').text(data.promotion_name || '').html() +
				'</span><span>-' + (data.promotion_discount_formatted || '') + '</span></div>'
			);
		} else {
			$promoLines.empty();
		}
	} else if (data.promotion_discount > 0) {
		$('.prime-cart-summary__row--promo').removeClass('d-none');
		$('#cartPagePromotionName').text(data.promotion_name || '');
		$('#cartPagePromotion').text('-' + (data.promotion_discount_formatted || ''));
	} else {
		$('.prime-cart-summary__row--promo').addClass('d-none');
	}
	$('#cartShipping, #cartPageShipping').text(data.shipping_formatted || cartT('free'));
	$('#cartTotal, #cartPageTotal').text(data.grand_total_formatted || data.total_formatted || '');

	$('#cartCount, #cartCountLabel, #items, #mobileCartBadge, .sm-cart-count-badge').text(count);
	$('.t4-cart-btn__total').text(data.total_formatted || data.grand_total_formatted || '0,00 ₺');
	if (count > 0) {
		$('#cartCount, #items, #mobileCartBadge, .sm-cart-count-badge').removeClass('d-none').show();
		$('#cartSummary, #cartFooter').prop('hidden', false);
		$('#cartClearBtn, #cartPageClearBtn').show();
	} else {
		$('#cartCount, #items, #mobileCartBadge').addClass('d-none').hide();
		$('.sm-header-mobile .sm-cart-count-badge').addClass('d-none').hide();
		$('.t4-cart-btn__badge.sm-cart-count-badge').removeClass('d-none').show().text('0');
		$('#cartSummary, #cartFooter').prop('hidden', true);
		$('#cartClearBtn, #cartPageClearBtn').hide();
		if ($('#cartPageList').length && !$('#cartPageList').children().length) {
			location.reload();
		}
	}
}

function cartRequest(action, idProduct, qty, idVariation, options) {
	options = options || {};
	var payload = {
		action: action,
		id_product: idProduct || 0,
		id_variation: idVariation || 0,
		qty: qty == null ? 1 : qty,
		token: csrfToken
	};

	if (options.cartKey) {
		payload.cart_key = options.cartKey;
	}

	if (options.options && typeof options.options === 'object') {
		payload.options = JSON.stringify(options.options);
	}

	var hasPersonalizationFields = options.personalizationFields && options.personalizationFields.length > 0;
	if (hasPersonalizationFields) {
		var form = new FormData();
		Object.keys(payload).forEach(function (key) { form.append(key, payload[key]); });
		options.personalizationFields.forEach(function (field) {
			if (field.type === 'file') {
				if (field.files.length) form.append(field.name, field.files[0]);
			} else {
				form.append(field.name, field.value.trim());
			}
		});
		payload = form;
	}

	return $.ajax({
		url: cartApiUrl,
		method: 'POST',
		dataType: 'json',
		data: payload,
		processData: !hasPersonalizationFields,
		contentType: hasPersonalizationFields ? false : 'application/x-www-form-urlencoded; charset=UTF-8'
	}).done(function (data) {
		if (data.success) {
			updateCartUI(data);
			if (action === 'add') {
				if (options.buynow) {
					window.location.href = (typeof domain !== 'undefined' ? domain : '/') + 'checkout';
					return;
				}
				showCart();
			}
		} else {
			showToast(data.message || cartT('genericError'), 'danger');
		}
	}).fail(function () {
		showToast(cartT('connectionError'), 'danger');
	});
}

$(document).on('click', '.addtocart', function () {
	var idProduct = $(this).data('id');
	var idVariation = parseInt(this.getAttribute('data-variation'), 10) || 0;
	var qty = 1;
	var qtyInput = document.getElementById('qty-input');
	var buynow = $(this).data('buynow') == 1 || $(this).attr('data-buynow') === '1';

	if (qtyInput && (!qtyInput.dataset.product || Number(qtyInput.dataset.product) === Number(idProduct))) {
		qty = parseInt(qtyInput.value, 10) || 1;
	}

	if ($(this).hasClass('requires-variation') && idVariation <= 0) {
		showToast(cartT('selectVariation') || 'Lütfen seçenekleri belirleyin', 'danger');
		return;
	}

	var selectedOptions = {};
	var optRoot = document.getElementById('productOptions');
	if (optRoot && $(this).hasClass('requires-options')) {
		var groups = optRoot.querySelectorAll('.product-option-group');
		for (var i = 0; i < groups.length; i++) {
			var groupEl = groups[i];
			var inp = groupEl.querySelector('.product-option-input');
			var groupName = (inp && inp.getAttribute('data-group')) || groupEl.getAttribute('data-group-name') || '';
			var value = inp ? String(inp.value || '').trim() : '';
			if (!groupName) {
				continue;
			}
			if (groupEl.getAttribute('data-required') === '1' && value === '') {
				showToast(optRoot.getAttribute('data-select-hint') || 'Lütfen seçenekleri belirleyin', 'danger');
				return;
			}
			if (value !== '') {
				selectedOptions[groupName] = value;
			}
		}
	}

	var personalization = document.getElementById('productPersonalization');
	var fields = [];
	if (personalization && Number(personalization.dataset.product) === Number(idProduct)) {
		fields = Array.from(personalization.querySelectorAll('[name]'));
		var invalid = fields.find(function (field) { return !field.checkValidity(); });
		if (invalid) {
			invalid.reportValidity();
			return;
		}
	}

	cartRequest('add', idProduct, qty, idVariation, {
		buynow: buynow, options: selectedOptions, personalizationFields: fields
	});
});

$(document).on('click', '.cart-qty-btn', function () {
	var idProduct = $(this).data('id');
	var idVariation = parseInt($(this).data('variation'), 10) || 0;
	var action = $(this).data('action');
	var $item = $(this).closest('.cart-item');
	var currentQty = parseFloat($item.find('.cart-qty-value').text()) || 1;
	var step = parseFloat($item.data('qty-step')) || 1;
	var maxQty = parseFloat($item.data('max-qty')) || 99;
	var newQty = Math.round((currentQty + (action === 'increase' ? step : -step)) * 1000) / 1000;

	if (action === 'increase' && newQty > maxQty) {
		showToast(cartT('stockLimit') + ' (' + maxQty + ')', 'danger');
		return;
	}

	cartRequest('update', idProduct, newQty, idVariation, { cartKey: this.dataset.cartKey || $item.attr('data-cart-key') });
});

$(document).on('click', '.cart-remove-btn', function () {
	cartRequest('remove', $(this).data('id'), 1, parseInt($(this).data('variation'), 10) || 0, {
		cartKey: this.dataset.cartKey || $(this).closest('.cart-item').attr('data-cart-key')
	});
});

$(document).on('click', '#cartClearBtn, #cartPageClearBtn', function () {
	if (!confirm(cartT('clearConfirm'))) {
		return;
	}

	$.ajax({
		url: cartApiUrl,
		method: 'POST',
		dataType: 'json',
		data: { action: 'clear', token: csrfToken }
	}).done(function (data) {
		updateCartUI(data);
		showToast(data.message || '', 'success');
		if ($('#cartPageList').length) {
			location.reload();
		}
	});
});

$(document).on('click', '.js-show-cart', function (e) {
	e.preventDefault();
	showCart();
});

$(document).on('click', '.cartHide', function () {
	hideCart();
});

$(document).on('click', '#cartOverlay', function () {
	hideCart();
});

$(document).on('click', '#cartAddedContinue, #cartAddedClose, #cartAddedOverlay', function () {
	hideCartAdded();
});

$(document).on('click', '#cartAddedGoCart', function () {
	hideCartAdded();
});

$(document).on('keydown', function (e) {
	if (e.key !== 'Escape') {
		return;
	}
	if ($('#cartAddedModal').hasClass('show')) {
		hideCartAdded();
		return;
	}
	if ($('#cartPanel').hasClass('show')) {
		hideCart();
	}
});

function showToast(message, cl) {
	if (!message) {
		return;
	}

	cl = cl || 'success';
	$('#tostAlert').removeClass('danger success');
	$('#tostAlert').addClass(cl);
	var toastEl = document.getElementById('tostAlert');
	$(toastEl).find('.toast-body').html(message);
	var toast = new bootstrap.Toast(toastEl);
	toast.show();
}
