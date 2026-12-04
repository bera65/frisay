<div class="ms-auth-page" data-auth-page="reset">
	<header class="ms-listhead">
		<div class="ms-listhead__copy">
			<h1 class="ms-listhead__title">{'Set New Password'|translate}</h1>
			<p class="ms-listhead__desc">{'Reset password subtitle'|translate}</p>
		</div>
	</header>

	<div class="ms-auth">
		{if $authSuccess}
		<div class="alert alert-success auth-notice">{$authSuccess|escape}</div>
		<p class="ms-auth__switch"><a href="{$domain}login">{'Back to login'|translate}</a></p>
		{elseif $authError && $resetToken == ''}
		<div class="alert alert-danger auth-notice">{$authError|escape}</div>
		<p class="ms-auth__switch"><a href="{$domain}forgot-password">{'Request new reset link'|translate}</a></p>
		{else}
		{if $authError}
		<div class="alert alert-danger auth-notice">{$authError|escape}</div>
		{/if}

		<form method="post" action="{$domain}reset-password?token={$resetToken|escape:'url'}" class="ms-auth__form">
			<input type="hidden" name="token" value="{$token}">
			<input type="hidden" name="resetPassword" value="1">

			<div class="ms-field">
				<label for="resetPassword">{'New Password'|translate}</label>
				<div class="auth-password-wrap">
					<input type="password" id="resetPassword" name="password" class="ms-input" minlength="8" required autocomplete="new-password">
					<button type="button" class="auth-password-toggle" data-target="#resetPassword" data-show-label="{'Show password'|translate|escape}" data-hide-label="{'Hide password'|translate|escape}" aria-label="{'Show password'|translate}">
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
					</button>
				</div>
				<p class="ms-field__hint">{'Password requirements hint'|translate}</p>
			</div>

			<div class="ms-field">
				<label for="resetPassword2">{'Password repeat'|translate}</label>
				<div class="auth-password-wrap">
					<input type="password" id="resetPassword2" name="password2" class="ms-input" minlength="8" required autocomplete="new-password">
					<button type="button" class="auth-password-toggle" data-target="#resetPassword2" data-show-label="{'Show password'|translate|escape}" data-hide-label="{'Hide password'|translate|escape}" aria-label="{'Show password'|translate}">
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
					</button>
				</div>
			</div>

			<button type="submit" class="ms-btn ms-btn--primary ms-btn--lg ms-auth__submit">{'Update Password'|translate}</button>
		</form>

		<p class="ms-auth__switch"><a href="{$domain}login">{'Back to login'|translate}</a></p>
		{/if}
	</div>
</div>
