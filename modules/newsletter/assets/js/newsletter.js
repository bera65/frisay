$(document).on('submit', '#footerNewsletterForm, .newsletter-tab-form, .fl-newsletter__form', function (event) {
	event.preventDefault();

	var $form = $(this);
	if ($form.data('newsletterPending')) {
		return;
	}

	var $status = $form.find('.newsletter-status');
	if (!$status.length) {
		$status = $('<div>', { class: 'newsletter-status', role: 'status', 'aria-atomic': 'true' }).appendTo($form);
	}

	function showResult(message, success) {
		$status
			.removeClass('alert-success alert-danger')
			.addClass('alert mt-2 mb-0 ' + (success ? 'alert-success' : 'alert-danger'))
			.text(message);
	}

	var url = $form.data('api-url');
	var email = $.trim($form.find('[name="email"]').val());
	var token = window.csrfToken || $form.find('[name="token"]').val();

	if (!url || !token) {
		showResult('Abonelik gönderilemedi. Sayfayı yenileyip tekrar deneyin.', false);
		return;
	}

	var $submit = $form.find(':submit:enabled');
	$form.data('newsletterPending', true);
	$submit.prop('disabled', true);
	$status.removeClass('alert-success alert-danger').text('Abonelik gönderiliyor…');

	$.ajax({
		url: url,
		method: 'POST',
		dataType: 'json',
		headers: {
			'X-CSRF-TOKEN': token,
			'X-Requested-With': 'XMLHttpRequest'
		},
		data: {
			email: email,
			token: token
		}
	}).done(function (data) {
		var success = !!(data && data.success);
		var fallback = success ? 'Bültene başarıyla abone oldunuz.' : 'Abonelik kaydedilemedi.';
		showResult((data && data.message) || fallback, success);

		if (success) {
			$form[0].reset();
		}
	}).fail(function (xhr) {
		var message = xhr.status === 403
			? 'Geçersiz istek. Sayfayı yenileyip tekrar deneyin.'
			: 'Abonelik gönderilemedi. Lütfen tekrar deneyin.';
		showResult((xhr.responseJSON && xhr.responseJSON.message) || message, false);
	}).always(function () {
		$form.removeData('newsletterPending');
		$submit.prop('disabled', false);
	});
});
