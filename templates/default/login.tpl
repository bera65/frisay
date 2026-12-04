<div class="ms-auth-page" data-auth-page="login">
	<header class="ms-listhead">
		<div class="ms-listhead__copy">
			<h1 class="ms-listhead__title">{'Sign In'|translate}</h1>
			<p class="ms-listhead__desc">{'Login subtitle'|translate|default:'Favorilerinizi ve fiyat alarmlarınızı yönetmek için hesabınıza giriş yapın.'}</p>
		</div>
	</header>

	<div class="ms-auth">
		{if $authNotice}
		<div class="alert alert-info auth-notice">{$authNotice|escape}</div>
		{/if}
		{if $authError}
		<div class="alert alert-danger auth-notice">{$authError|escape}</div>
		{/if}

		{if $googleLoginUrl}
		<a href="{$googleLoginUrl|escape}" class="ms-auth__google">
			<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
			<span>{'Sign in with Google'|translate|default:'Google ile giriş yap'}</span>
		</a>
		<div class="ms-auth__divider"><span>{'or'|translate|default:'veya'}</span></div>
		{/if}

		<form id="loginPageForm" method="post" action="{$domain}login" class="ms-auth__form">
			<input type="hidden" name="token" value="{$token}">
			<input type="hidden" name="loginUser" value="1">

			<div class="ms-field">
				<label for="loginPagePhone">{'Email'|translate|default:'E-posta'}</label>
				<input type="text" id="loginPagePhone" name="login" class="ms-input" placeholder="{'Email or phone placeholder'|translate|default:'ornek@mail.com'}" value="{$formData.login|default:$formData.phone|default:''|escape}" required autocomplete="username">
			</div>

			<div class="ms-field">
				<label for="loginPagePassword">{'Password'|translate}</label>
				<div class="auth-password-wrap">
					<input type="password" id="loginPagePassword" name="password" class="ms-input" placeholder="{'Password placeholder'|translate}" required autocomplete="current-password">
					<button type="button" class="auth-password-toggle" data-target="#loginPagePassword" data-show-label="{'Show password'|translate|escape}" data-hide-label="{'Hide password'|translate|escape}" aria-label="{'Show password'|translate}">
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
					</button>
				</div>
			</div>

			<div class="ms-auth__row">
				<label class="ms-check" for="loginPageRemember">
					<input type="checkbox" id="loginPageRemember" name="remember" value="1" checked>
					<span>{'Remember me'|translate}</span>
				</label>
				<a class="ms-auth__link" href="{$domain}forgot-password">{'Forgot password'|translate}</a>
			</div>

			{if $hooks.auth_login}
			{$hooks.auth_login nofilter}
			{/if}

			<button type="submit" class="ms-btn ms-btn--primary ms-btn--lg ms-auth__submit" id="loginPageSubmit">{'Sign In'|translate}</button>
		</form>

		<p class="ms-auth__switch">
			{'No account yet'|translate|default:'Hesabınız yok mu?'}
			<a href="{$domain}register">{'Sign Up'|translate|default:'Kayıt olun'}</a>
		</p>
	</div>
</div>
