<div class="ms-auth-page" data-auth-page="forgot">
	<header class="ms-listhead">
		<div class="ms-listhead__copy">
			<h1 class="ms-listhead__title">{'Forgot Password'|translate}</h1>
			<p class="ms-listhead__desc">{'Reset link subtitle'|translate}</p>
		</div>
	</header>

	<div class="ms-auth">
		{if $authSuccess}
		<div class="alert alert-success auth-notice">{$authSuccess|escape}</div>
		<p class="ms-auth__switch"><a href="{$domain}login">{'Back to login'|translate}</a></p>
		{else}
		{if $authError}
		<div class="alert alert-danger auth-notice">{$authError|escape}</div>
		{/if}

		<form method="post" action="{$domain}forgot-password" class="ms-auth__form">
			<input type="hidden" name="token" value="{$token}">
			<input type="hidden" name="forgotPassword" value="1">

			<div class="ms-field">
				<label for="forgotEmail">{'Email'|translate}</label>
				<input type="email" id="forgotEmail" name="email" class="ms-input" placeholder="{'Email placeholder'|translate}" value="{$formData.email|default:''|escape}" required autocomplete="email">
			</div>

			<button type="submit" class="ms-btn ms-btn--primary ms-btn--lg ms-auth__submit">{'Send Reset Link'|translate}</button>
		</form>

		<p class="ms-auth__switch"><a href="{$domain}login">{'Back to login'|translate}</a></p>
		{/if}
	</div>
</div>
