<!DOCTYPE html>
<html lang="{$adminLang|default:'tr'|escape}">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>{'Forgot password'|adminT} | {$siteName|escape}</title>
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
				<h2>{'Forgot password'|adminT}</h2>
				<p>{'Enter your admin email to receive a reset link'|adminT}</p>
			</header>

			{if $loginSuccess}
			<div class="alert alert-success admin-login-alert" role="status">{$loginSuccess|escape}</div>
			<p class="admin-login-back">
				<a href="{$adminUrl}login">{'Back to login'|adminT}</a>
			</p>
			{else}
			{if $loginError}
			<div class="alert alert-danger admin-login-alert" role="alert">{$loginError|escape}</div>
			{/if}

			<form method="post" action="{$adminUrl}forgot-password" class="admin-login-form" autocomplete="on">
				<input type="hidden" name="adminForgotPassword" value="1">
				<input type="hidden" name="token" value="{$adminToken}">

				<div class="admin-login-field">
					<label class="form-label" for="adminForgotEmail">{'Email'|adminT}</label>
					<div class="admin-login-input-wrap">
						<span class="admin-login-input-wrap__icon" aria-hidden="true">
							<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
						</span>
						<input type="email" name="email" id="adminForgotEmail" class="form-control admin-login-input" required autofocus placeholder="admin@ornek.com" autocomplete="email" value="{$formEmail|escape}">
					</div>
				</div>
				<button type="submit" class="btn btn-admin-primary admin-login-submit w-100">
					{'Send Reset Link'|adminT}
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
</body>
</html>
