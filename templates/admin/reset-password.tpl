<!DOCTYPE html>
<html lang="{$adminLang|default:'tr'|escape}">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>{'Reset Password'|adminT} | {$siteName|escape}</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="{$domain}templates/admin/css/bootstrap.min.css">
	<link rel="stylesheet" href="{$adminCssDir}admin.css?v={$smarty.now}">
	<link rel="icon" type="image/x-icon" href="{$domain}img/faviconAdmin.ico">
</head>
<body class="admin-login-body admin-login-body--split">
<div class="admin-login-shell">
{include file='admin/partials/login-showcase.tpl'}

	<section class="admin-login-main">
{include file='admin/partials/login-auth-toolbar.tpl'}

		<div class="admin-login-panel">
			<header class="admin-login-panel__head">
				<h2>{'Set a new password'|adminT}</h2>
				<p>{'Enter your new admin password'|adminT}</p>
			</header>

			{if $loginSuccess}
			<div class="alert alert-success admin-login-alert" role="status">{$loginSuccess|escape}</div>
			<p class="admin-login-back">
				<a href="{$adminUrl}login">{'Back to login'|adminT}</a>
			</p>
			{elseif !$resetToken}
			{if $loginError}
			<div class="alert alert-danger admin-login-alert" role="alert">{$loginError|escape}</div>
			{/if}
			<p class="admin-login-back">
				<a href="{$adminUrl}forgot-password">{'Request new reset link'|adminT}</a>
			</p>
			{else}
			{if $loginError}
			<div class="alert alert-danger admin-login-alert" role="alert">{$loginError|escape}</div>
			{/if}

			<form method="post" action="{$adminUrl}reset-password?rt={$resetToken|escape:'url'}" class="admin-login-form" autocomplete="on">
				<input type="hidden" name="adminResetPassword" value="1">
				<input type="hidden" name="token" value="{$adminToken}">
				<input type="hidden" name="reset_token" value="{$resetToken|escape}">

				<div class="admin-login-field">
					<label class="form-label" for="adminResetPassword">{'New password'|adminT}</label>
					<div class="admin-login-input-wrap admin-login-password">
						<span class="admin-login-input-wrap__icon" aria-hidden="true">
							<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
						</span>
						<input type="password" name="password" id="adminResetPassword" class="form-control admin-login-input" required autofocus minlength="8" placeholder="••••••••" autocomplete="new-password">
						<button type="button" class="admin-login-password__toggle" id="adminResetTogglePass" aria-label="{'Show password'|adminT}" data-show-label="{'Show password'|adminT}" data-hide-label="{'Hide password'|adminT}">
							<svg class="icon-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
							<svg class="icon-hide d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
						</button>
					</div>
				</div>
				<div class="admin-login-field">
					<label class="form-label" for="adminResetPassword2">{'Confirm password'|adminT}</label>
					<div class="admin-login-input-wrap admin-login-password">
						<span class="admin-login-input-wrap__icon" aria-hidden="true">
							<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
						</span>
						<input type="password" name="password2" id="adminResetPassword2" class="form-control admin-login-input" required minlength="8" placeholder="••••••••" autocomplete="new-password">
						<button type="button" class="admin-login-password__toggle" id="adminResetTogglePass2" aria-label="{'Show password'|adminT}" data-show-label="{'Show password'|adminT}" data-hide-label="{'Hide password'|adminT}">
							<svg class="icon-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
							<svg class="icon-hide d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
						</button>
					</div>
				</div>
				<button type="submit" class="btn btn-admin-primary admin-login-submit w-100">
					{'Update password'|adminT}
					<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
				</button>
			</form>

			<p class="admin-login-back">
				<a href="{$adminUrl}login">{'← Back to login'|adminT}</a>
			</p>
			{/if}
		</div>

{include file='admin/partials/login-auth-foot.tpl'}
	</section>
</div>
<script src="{$domain}templates/admin/js/popper.min.js"></script>
<script src="{$domain}templates/admin/js/bootstrap.min.js"></script>
<script>
(function () {
	function bindToggle(btnId, inputId) {
		var btn = document.getElementById(btnId);
		var input = document.getElementById(inputId);
		if (!btn || !input) return;
		btn.addEventListener('click', function () {
			var show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			btn.setAttribute('aria-label', show ? btn.getAttribute('data-hide-label') : btn.getAttribute('data-show-label'));
			btn.querySelector('.icon-show').classList.toggle('d-none', show);
			btn.querySelector('.icon-hide').classList.toggle('d-none', !show);
		});
	}
	bindToggle('adminResetTogglePass', 'adminResetPassword');
	bindToggle('adminResetTogglePass2', 'adminResetPassword2');
})();
</script>
</body>
</html>
