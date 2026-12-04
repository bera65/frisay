<div class="prime-container prime-page">
	<div class="checkout-success text-center py-2">
		<div class="success-icon mb-3">✓</div>
		<h1 class="prime-page__title mb-2">{'Order received'|translate}</h1>
		<p class="text-muted mb-4">{'Your order number'|translate} <strong>{$order.reference}</strong></p>

		<div class="prime-page-card text-start mx-auto mb-4" style="max-width: 640px;">
			<div class="row g-3 small">
				<div class="col-md-6">
					<p class="mb-1 text-muted">{'Status'|translate}</p>
					<p class="fw-semibold mb-0">{$order.status_label}</p>
				</div>
				<div class="col-md-6">
					<p class="mb-1 text-muted">{'Payment'|translate}</p>
					<p class="fw-semibold mb-0">{$order.payment_label}</p>
				</div>
				<div class="col-md-6">
					<p class="mb-1 text-muted">{'Total'|translate}</p>
					<p class="fw-semibold mb-0">{$order.total_formatted}</p>
				</div>
				<div class="col-md-6">
					<p class="mb-1 text-muted">{'Date'|translate}</p>
					<p class="fw-semibold mb-0">{$order.date_formatted}</p>
				</div>
			</div>

			{if $hooks.order_confirmation}{$hooks.order_confirmation nofilter}{/if}

			{assign var="hasVirtual" value=false}
			{foreach $order.items as $item}
				{if $item.is_virtual}{assign var="hasVirtual" value=true}{/if}
			{/foreach}
			{if $hasVirtual}
			<div class="alert alert-info small mt-3 mb-0">
				{'Virtual product checkout notice'|translate}
				<a href="{$domain}my-account?order={$order.id_order}">{'Order Detail'|translate}</a>.
			</div>
			{/if}
		</div>

		{if $isGuestOrder}
		<div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mx-auto mb-4 text-start" style="max-width:640px;">
			<div><strong>{'Create an account for this order'|translate}</strong><p class="text-muted small mb-0">{'Set a password to create your account and keep this order in your account history.'|translate}</p></div>
			<div class="d-flex gap-2 flex-wrap"><button type="button" class="prime-btn prime-btn--primary" data-bs-toggle="modal" data-bs-target="#guestOrderRegisterModal">{'One-click sign up'|translate}</button><a href="{$domain}" class="prime-btn prime-btn--outline">{'Back to home'|translate}</a></div>
		</div>
		<div class="modal fade" id="guestOrderRegisterModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="guestOrderRegisterForm" method="post" action="{$domain}checkout-success?id={$order.id_order}"><div class="modal-header"><h5 class="modal-title">{'Create my account'|translate}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="alert alert-danger small{if !$guestRegisterError} d-none{/if}" id="guestOrderRegisterAlert">{$guestRegisterError|escape}</div><input type="hidden" name="registerFromOrder" value="1"><input type="hidden" name="token" value="{$token}"><p class="text-muted small">{'Your account will be created with the order contact information below.'|translate}</p><div class="row g-3 mb-3"><div class="col-12"><label class="form-label">{'Full Name'|translate}</label><input type="text" class="form-control" value="{$guestForm.full_name|escape}" readonly></div><div class="col-md-6"><label class="form-label">{'Phone'|translate}</label><input type="text" class="form-control" value="{$guestForm.phone|escape}" readonly></div><div class="col-md-6"><label class="form-label">{'Email'|translate}</label><input type="email" class="form-control" value="{$guestForm.email|escape}" readonly></div></div><label class="form-label" for="guestOrderPassword">{'Password'|translate}</label><input type="password" id="guestOrderPassword" name="password" class="form-control" required minlength="{$passwordPolicy.minLength|default:8}" autocomplete="new-password" placeholder="{'Password placeholder'|translate}"><div class="form-text">{$passwordPolicy.hint|escape}</div></div><div class="modal-footer"><button type="submit" class="prime-btn prime-btn--primary">{'Create my account'|translate}</button></div></form></div></div></div>
		<script>
		(function () {
			var modalEl = document.getElementById('guestOrderRegisterModal');
			var form = document.getElementById('guestOrderRegisterForm');
			var alertEl = document.getElementById('guestOrderRegisterAlert');
			var policy = {$passwordPolicyJson nofilter};
			if ({if $guestRegisterError}true{else}false{/if} && modalEl && window.bootstrap) bootstrap.Modal.getOrCreateInstance(modalEl).show();
			if (!form) return;
			form.addEventListener('submit', function (event) {
				var password = document.getElementById('guestOrderPassword').value || '';
				var message = '';
				if (password.length < policy.minLength) message = policy.tooShort;
				else if (policy.requireComplexity && (!/[A-Za-z]/.test(password) || !/[0-9]/.test(password))) message = policy.needComplex;
				if (!message) return;
				event.preventDefault();
				alertEl.textContent = message;
				alertEl.classList.remove('d-none');
			});
		})();
		</script>
		{/if}

		{if !$isGuestOrder}
		<div class="d-flex flex-wrap gap-2 justify-content-center">
			<a href="{$domain}my-account?order={$order.id_order}" class="prime-btn prime-btn--primary">{'Order Detail'|translate}</a>
			<a href="{$domain}my-account?tab=orders" class="prime-btn prime-btn--outline">{'My Orders'|translate}</a>
			<a href="{$domain}" class="prime-btn prime-btn--outline">{'Back to home'|translate}</a>
		</div>
		{/if}
	</div>
</div>
