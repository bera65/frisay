(function ($) {
	'use strict';

	function postAccount(action, data) {
		return $.ajax({
			url: typeof accountApiUrl !== 'undefined' ? accountApiUrl : (domain + 'api/account.php'),
			method: 'POST',
			dataType: 'json',
			data: $.extend({ action: action, token: csrfToken }, data || {})
		});
	}

	function showToast(message, type) {
		if (typeof window.showToast === 'function' && window.showToast !== showToast) {
			window.showToast(message, type === 'error' ? 'danger' : (type || 'success'));
			return;
		}
		var $toast = $('#tostAlert');
		if (!$toast.length) {
			alert(message);
			return;
		}
		var kind = (type === 'error' || type === 'danger') ? 'danger' : 'success';
		var title = $toast.attr('data-title-' + kind) || (kind === 'danger' ? 'Error!' : 'Success!');
		$toast
			.removeClass('is-success is-danger is-warning is-info text-bg-success text-bg-danger text-bg-info')
			.addClass('is-' + kind);
		$toast.find('.sm-toast__title').text(title);
		$toast.find('.sm-toast__message, .toast-body').text(message);
		var toast = bootstrap.Toast.getOrCreateInstance($toast[0], { delay: 3500 });
		toast.show();
	}

	// Password visibility (auth-pages.js handles .auth-password-toggle globally)

	function openAccountTab(tab) {
		if (!tab) {
			return;
		}
		$('[data-account-tab]').removeClass('is-active');
		$('[data-account-tab="' + tab + '"]').addClass('is-active');
		$('[data-account-panel]').removeClass('is-active');
		$('[data-account-panel="' + tab + '"]').addClass('is-active');
		$('.sn-acc-hub').addClass('is-hidden');
		$('.sn-acc-detail').addClass('is-open');
		window.scrollTo({ top: 0, behavior: 'smooth' });
	}

	function showAccountHub() {
		$('[data-account-tab]').removeClass('is-active');
		$('[data-account-panel]').removeClass('is-active');
		$('.sn-acc-hub').removeClass('is-hidden');
		$('.sn-acc-detail').removeClass('is-open');
		if (window.history && window.history.replaceState) {
			window.history.replaceState({}, '', window.location.pathname);
		}
	}

	$(document).on('click', '[data-account-tab]', function () {
		openAccountTab($(this).data('account-tab'));
	});

	$(document).on('click', '[data-account-back]', function () {
		showAccountHub();
	});

	$(function () {
		var params = new URLSearchParams(window.location.search);
		var hash = (window.location.hash || '').replace('#', '');
		var hashTabs = { notifications: 1, addresses: 1, profile: 1, password: 1, orders: 1 };
		if (params.get('tab')) {
			openAccountTab(params.get('tab'));
		} else if (hashTabs[hash]) {
			openAccountTab(hash);
		} else if (params.get('order') || params.get('filter')) {
			openAccountTab('orders');
		}
	});

	// Profile
	$('#profileForm').on('submit', function (e) {
		e.preventDefault();
		var $form = $(this);
		postAccount('update_profile', {
			full_name: $form.find('[name="full_name"]').val(),
			phone: $form.find('[name="phone"]').val(),
			email: $form.find('[name="email"]').val()
		}).done(function (res) {
			if (res.success) {
				showToast(res.message || 'OK');
				if (res.user) {
					$('#sidebarFullName, #welcomeFullName, #overviewFullName').text(res.user.user_full_name || '');
					$('#sidebarEmail, #overviewEmail').text(res.user.email || '');
					$('#profileFullName').val(res.user.user_full_name || '');
					$('#profilePhone').val(res.user.phone || '');
					$('#profileEmail').val(res.user.email || '');
					if (res.user.user_full_name) {
						var parts = String(res.user.user_full_name).trim().split(/\s+/);
						var initials = parts[0] ? parts[0].charAt(0).toUpperCase() : '?';
						if (parts[1]) {
							initials += parts[1].charAt(0).toUpperCase();
						}
						$('#accountAvatar').text(initials);
					}
				}
			} else {
				showToast(res.message || 'Error', 'error');
			}
		}).fail(function () {
			showToast('Connection error', 'error');
		});
	});

	// Password
	$('#passwordForm').on('submit', function (e) {
		e.preventDefault();
		var $form = $(this);
		var p1 = $form.find('[name="new_password"]').val();
		var p2 = $form.find('[name="new_password2"]').val();
		if (p1 !== p2) {
			showToast('Passwords do not match', 'error');
			return;
		}
		postAccount('update_password', {
			current_password: $form.find('[name="current_password"]').val(),
			new_password: p1
		}).done(function (res) {
			showToast(res.message || (res.success ? 'OK' : 'Error'), res.success ? 'success' : 'error');
			if (res.success) $form[0].reset();
		});
	});

	// Address form
	$('#addressForm').on('submit', function (e) {
		e.preventDefault();
		var $form = $(this);
		postAccount('save_address', $form.serialize()).done(function (res) {
			showToast(res.message || (res.success ? 'OK' : 'Error'), res.success ? 'success' : 'error');
			if (res.success) window.location.reload();
		});
	});

	$(document).on('click', '.delete-address', function () {
		if (!confirm('Delete this address?')) return;
		postAccount('delete_address', { id_address: $(this).data('id') }).done(function (res) {
			if (res.success) window.location.reload();
			else showToast(res.message, 'error');
		});
	});

	$(document).on('click', '.set-default-address', function () {
		postAccount('set_default_address', { id_address: $(this).data('id') }).done(function (res) {
			if (res.success) window.location.reload();
		});
	});

	$(document).on('click', '.edit-address', function () {
		var $btn = $(this);
		$('#addressIdInput').val($btn.data('id'));
		$('#addressFormTitle').text('Edit Address');
		$('#cancelAddressEdit').removeClass('d-none');
		var $form = $('#addressForm');
		$form.find('[name="label"]').val($btn.data('label'));
		$form.find('[name="full_name"]').val($btn.data('fullName'));
		$form.find('[name="phone"]').val($btn.data('phone'));
		$form.find('[name="city"]').val($btn.data('city'));
		$form.find('[name="district"]').val($btn.data('district'));
		$form.find('[name="address_text"]').val($btn.data('addressText'));
		$form.find('[name="company_name"]').val($btn.data('companyName'));
		$form.find('[name="tax_office"]').val($btn.data('taxOffice'));
		$form.find('[name="tax_number"]').val($btn.data('taxNumber'));
		$('#addressDefaultCheck').prop('checked', parseInt($btn.data('isDefault'), 10) === 1);
		$('html, body').animate({ scrollTop: $('#addressForm').offset().top - 80 }, 300);
	});

	$('#cancelAddressEdit').on('click', function () {
		$('#addressIdInput').val(0);
		$('#addressForm')[0].reset();
		$('#addressFormTitle').text('Add New Address');
		$(this).addClass('d-none');
	});

	// Notifications
	$(document).on('click', '.mark-notification-read', function () {
		var id = $(this).data('id');
		postAccount('mark_notification_read', { id_notification: id }).done(function (res) {
			if (res.success) window.location.reload();
		});
	});

	$('#markAllNotificationsRead').on('click', function () {
		postAccount('mark_all_notifications_read').done(function () {
			window.location.reload();
		});
	});

	// Logout
	$('#logoutBtn').on('click', function () {
		$.post(typeof authApiUrl !== 'undefined' ? authApiUrl : (domain + 'api/auth.php'), {
			action: 'logout',
			token: csrfToken
		}).always(function () {
			window.location.href = domain;
		});
	});

	// Checkout address toggle
	var checkoutAddressMode = 'selected';
	var checkoutCityTimer = null;
	function refreshCargoForCity() {
		var city = $.trim($('#checkoutCity').val() || '');
		if (!$('#checkoutCity').length) return;
		$.post(typeof couponApiUrl !== 'undefined' ? couponApiUrl : (domain + 'api/coupon.php'), {
			action: 'set_destination_city', city: city, token: csrfToken
		}).done(function (res) {
			if (res.success) refreshCheckoutTotals(res);
		});
	}

	function syncCheckoutAddressFields() {
		var $checked = $('.checkout-address-radio:checked');
		var $fields = $('#checkoutAddressFields');
		if (!$fields.length) return;
		if (checkoutAddressMode === 'selected' && !$checked.length) checkoutAddressMode = 'new';
		var lockCheckoutFlow = typeof isLoggedIn !== 'undefined' && isLoggedIn && (checkoutAddressMode === 'new' || checkoutAddressMode === 'edit');
		$('.checkout-flow-locked').toggleClass('d-none', lockCheckoutFlow);

		if (checkoutAddressMode === 'new' || checkoutAddressMode === 'edit') {
			$fields.removeClass('d-none');
			$fields.find('.checkout-field').prop('disabled', false);
			$('#checkoutAddressSaveActions').removeClass('d-none');
			$('#checkoutAddressSaveButton').text(checkoutAddressMode === 'edit' ? $('#checkoutAddressSaveButton').data('update-label') : $('#checkoutAddressSaveButton').data('save-label'));
			$('#checkoutAddressEdit').toggleClass('d-none', checkoutAddressMode !== 'selected');
		} else {
			var $radio = $checked;
			$('#checkoutCustomerName').val($radio.data('fullName') || '');
			$('#checkoutCustomerPhone').val($radio.data('phone') || '');
			$('#checkoutCity').val($radio.data('city') || '');
			$('#checkoutDistrict').val($radio.data('district') || '');
			$('#checkoutAddressText').val($radio.data('addressText') || '');
			$fields.addClass('d-none');
			$fields.find('.checkout-field').prop('disabled', true);
			$('#checkoutAddressSaveActions').addClass('d-none');
			$('#checkoutAddressEdit').removeClass('d-none');
		}
		$('#checkoutNewAddressId').prop('disabled', checkoutAddressMode !== 'new');
		refreshCargoForCity();
	}

	$(document).on('change', '.checkout-address-radio', function () {
		checkoutAddressMode = 'selected';
		syncCheckoutAddressFields();
	});
	$('#checkoutAddressAdd').on('click', function () {
		checkoutAddressMode = 'new';
		$('.checkout-address-radio').prop('checked', false);
		$('#checkoutAddressLabel').val('');
		$('#checkoutCustomerName, #checkoutCustomerPhone, #checkoutCity, #checkoutDistrict, #checkoutAddressText').val('');
		syncCheckoutAddressFields();
	});
	$('#checkoutAddressEdit').on('click', function () {
		checkoutAddressMode = 'edit';
		$('#checkoutAddressLabel').val($('.checkout-address-radio:checked').data('label') || '');
		syncCheckoutAddressFields();
	});
	$(document).on('input change', '#checkoutCity', function () {
		clearTimeout(checkoutCityTimer);
		checkoutCityTimer = setTimeout(refreshCargoForCity, 300);
	});
	$('#checkoutBillingToggle').on('click', function () {
		var $fields = $('#checkoutBillingFields');
		$fields.toggleClass('d-none');
		$(this).attr('aria-expanded', !$fields.hasClass('d-none'));
	});
	function saveCheckoutAddress(makeDefault) {
		var $selected = $('.checkout-address-radio:checked');
		var id = checkoutAddressMode === 'edit' ? $selected.val() : 0;
		postAccount('save_address', {
			id_address: id, label: $('#checkoutAddressLabel').val(), full_name: $('#checkoutCustomerName').val(),
			phone: $('#checkoutCustomerPhone').val(), city: $('#checkoutCity').val(), district: $('#checkoutDistrict').val(),
			address_text: $('#checkoutAddressText').val(), company_name: $selected.data('companyName') || '',
			tax_office: $selected.data('taxOffice') || '', tax_number: $selected.data('taxNumber') || '',
			is_default: makeDefault ? 1 : 0
		}).done(function (res) {
			if (res.success) window.location.reload();
			else showToast(res.message || 'Error', 'error');
		});
	}
	$('#checkoutAddressSaveButton').on('click', function () {
		if (checkoutAddressMode === 'edit') { saveCheckoutAddress(false); return; }
		var modal = document.getElementById('checkoutDefaultAddressModal');
		if (modal && window.bootstrap) bootstrap.Modal.getOrCreateInstance(modal).show();
		else saveCheckoutAddress(false);
	});
	$('#checkoutSaveAddressYes').on('click', function () { saveCheckoutAddress(true); });
	$('#checkoutSaveAddressNo').on('click', function () { saveCheckoutAddress(false); });
	$('#checkoutAddressSaveButton').data('save-label', $('#checkoutAddressSaveButton').data('save-label') || $('#checkoutAddressSaveButton').text());
	syncCheckoutAddressFields();

	// Coupon
	function refreshCheckoutTotals(data) {
		if (!data) return;
		if (data.subtotal_formatted) $('#checkoutSubtotal').text(data.subtotal_formatted);
		var $promoLines = $('#checkoutPromotionLines');
		if ($promoLines.length) {
			if (data.promotion_lines && data.promotion_lines.length) {
				$promoLines.html(data.promotion_lines.map(function (line) {
					return '<div class="checkout-summary__row checkout-summary__row--discount"><span>' +
						$('<div>').text(line.name || '').html() +
						'</span><span>-' + (line.discount_formatted || '') + '</span></div>';
				}).join(''));
			} else if ((data.promotion_discount || 0) > 0) {
				$promoLines.html(
					'<div class="checkout-summary__row checkout-summary__row--discount"><span>' +
					$('<div>').text(data.promotion_name || '').html() +
					'</span><span>-' + (data.promotion_discount_formatted || '') + '</span></div>'
				);
			} else {
				$promoLines.empty();
			}
		} else if (data.promotion_discount > 0) {
			$('#checkoutPromotionRow').removeClass('d-none');
			$('#checkoutPromotionName').text(data.promotion_name || '');
			$('#checkoutPromotion').text('-' + data.promotion_discount_formatted);
		} else {
			$('#checkoutPromotionRow').addClass('d-none');
		}
		if (data.coupon_discount > 0) {
			$('#checkoutCouponDiscountRow').removeClass('d-none');
			$('#checkoutCouponLabel').text('Kupon: ' + (data.coupon_code || ''));
			$('#checkoutCouponDiscount').text('-' + data.coupon_discount_formatted);
		} else {
			$('#checkoutCouponDiscountRow').addClass('d-none');
		}
		if (data.discount > 0) {
			$('#checkoutDiscountRow').removeClass('d-none');
			$('#checkoutDiscount').text('-' + data.discount_formatted);
		} else {
			$('#checkoutDiscountRow').addClass('d-none');
		}
		if (data.payment_discount > 0) {
			$('#checkoutPaymentDiscountRow').removeClass('d-none');
			$('#checkoutPaymentDiscountLabel').text(data.payment_discount_label || 'Ödeme indirimi');
			$('#checkoutPaymentDiscount').text('-' + (data.payment_discount_formatted || ''));
		} else {
			$('#checkoutPaymentDiscountRow').addClass('d-none');
		}
		if (data.shipping_formatted) $('#checkoutShipping').text(data.shipping_formatted);
		if (typeof data.has_gift_wrap !== 'undefined') {
			if (data.has_gift_wrap) {
				$('#checkoutGiftWrapRow').removeClass('d-none');
				$('#checkoutGiftWrap').text(data.gift_wrap_fee_formatted || '');
			} else {
				$('#checkoutGiftWrapRow').addClass('d-none');
			}
		}
		if (data.total_formatted) {
			$('#checkoutTotal').text(data.total_formatted);
			$('#checkoutSubmitTotal').text(data.total_formatted);
		}
		if (data.cargo_options) {
			$('#checkoutCargoList .checkout-payment-card').addClass('d-none');
			data.cargo_options.forEach(function (opt) {
				$('input[name="id_cargo"][value="' + opt.id_cargo + '"]').closest('.checkout-payment-card').removeClass('d-none');
				$('.checkout-cargo-fee[data-cargo-id="' + opt.id_cargo + '"]').text(opt.fee_formatted || '');
				if (opt.selected) $('input[name="id_cargo"][value="' + opt.id_cargo + '"]').prop('checked', true);
			});
		}
	}

	$(document).on('change', 'input[name="id_cargo"]', function () {
		var idCargo = $(this).val();
		$.post(typeof couponApiUrl !== 'undefined' ? couponApiUrl : (domain + 'api/coupon.php'), {
			action: 'set_cargo',
			id_cargo: idCargo,
			token: csrfToken
		}).done(function (res) {
			if (res.success) refreshCheckoutTotals(res);
		});
	});

	$(document).on('change', 'input[name="payment_method"]', function () {
		var method = $(this).val();
		$.post(typeof couponApiUrl !== 'undefined' ? couponApiUrl : (domain + 'api/coupon.php'), {
			action: 'set_payment',
			payment_method: method,
			token: csrfToken
		}).done(function (res) {
			if (res.success) refreshCheckoutTotals(res);
		});
	});

	$(document).on('change', '#giftWrapCheck', function () {
		$.post(typeof couponApiUrl !== 'undefined' ? couponApiUrl : (domain + 'api/coupon.php'), {
			action: 'set_gift_wrap',
			gift_wrap: $(this).is(':checked') ? 1 : 0,
			token: csrfToken
		}).done(function (res) {
			if (res.success) refreshCheckoutTotals(res);
		});
	});

	$(document).on('click', '.sn-cko-legal', function (e) {
		e.preventDefault();
		e.stopPropagation();
		var target = this.getAttribute('data-bs-target');
		if (target && window.bootstrap) {
			var el = document.querySelector(target);
			if (el) {
				bootstrap.Modal.getOrCreateInstance(el).show();
			}
		}
	});

	$('#applyCouponBtn').on('click', function () {
		var code = $('#couponCodeInput').val();
		$.post(typeof couponApiUrl !== 'undefined' ? couponApiUrl : (domain + 'api/coupon.php'), {
			action: 'apply',
			code: code,
			token: csrfToken
		}).done(function (res) {
			showToast(res.message || (res.success ? 'OK' : 'Error'), res.success ? 'success' : 'error');
			if (res.success) refreshCheckoutTotals(res);
		});
	});

	$('#removeCouponBtn').on('click', function () {
		$.post(typeof couponApiUrl !== 'undefined' ? couponApiUrl : (domain + 'api/coupon.php'), {
			action: 'remove',
			token: csrfToken
		}).done(function (res) {
			if (res.success) {
				$('#couponCodeInput').val('');
				refreshCheckoutTotals(res);
				window.location.reload();
			}
		});
	});

})(jQuery);
