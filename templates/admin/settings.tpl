{if $flash}
	<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
		<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
			<div class="toast-icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-icon lucide-check"><path d="M20 6 9 17l-5-5"/></svg>
			</div>
			<div class="toast-body p-0">
				<div class="toast-message">
					{$flash|escape}
				</div>
			</div>
			<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
		</div>
	</div>
{/if}

<section class="settings-workspace">
	{if $settingsTab == 'overview'}
	<header class="settings-workspace__header">
		<label class="settings-catalog-search" for="settingsCatalogSearch"><i data-lucide="search"></i><input type="search" id="settingsCatalogSearch" placeholder="{'Search settings...'|adminT}" autocomplete="off"><kbd>ESC</kbd></label>
		<a href="https://www.youtube.com/@frisaycom" target="_blank" rel="noopener noreferrer" class="settings-workspace__help-link"><i data-lucide="circle-play"></i> {'Help videos'|adminT}</a>
	</header>
	{/if}

{if $settingsTab == 'overview'}
<div class="settings-catalog" aria-label="{'Site settings'|adminT}">
	{foreach $settingsCatalog as $settingCard}
	<a href="{$settingCard.url|escape}" class="settings-catalog__card settings-catalog__card--{$settingCard.tone|escape}" data-settings-card data-settings-search="{$settingCard.title|escape} {$settingCard.section|default:''|escape} {$settingCard.description|escape}">
		<span class="settings-catalog__head">
			<span class="settings-catalog__icon"><i data-lucide="{$settingCard.icon|escape}"></i></span>
		<span class="settings-catalog__title"><strong>{$settingCard.title|escape}</strong><small>{if !empty($settingCard.section)}{$settingCard.section|escape}{else}{'Settings'|adminT}{/if}</small></span>
		</span>
		<span class="settings-catalog__description">{$settingCard.description|escape}</span>
		<span class="settings-catalog__footer"><span>{'Manage'|adminT}</span><span class="settings-catalog__action"><i data-lucide="settings-2"></i> {'Configure'|adminT}</span></span>
	</a>
	{/foreach}
</div>
<p class="settings-catalog__empty" id="settingsCatalogEmpty" hidden><i data-lucide="search-x"></i> {'No settings matched your search.'|adminT}</p>
{else}
<a href="{$adminUrl}settings" class="settings-back-link"><i data-lucide="arrow-left"></i> {'All settings'|adminT}</a>
<div class="row g-4 settings-workspace__layout">
	<div class="col-lg-8">
		<form method="post">
			<input type="hidden" name="saveSettings" value="1">
			<input type="hidden" name="token" value="{$adminToken}">
			<input type="hidden" name="settings_tab" value="{$settingsTab|escape}">

			<div class="settings-tab-panel{if $settingsTab != 'general'} d-none{/if}">
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="settings"></i></span>
	<h5 class="mb-0 fw-bold">{'General'|adminT}</h5>
</div>
					<div class="settings-form-row">
						<label class="form-label" for="siteName">{$settingsKeys.SITE_NAME.label|adminT|escape}</label>
						<input type="text" name="SITE_NAME" id="siteName" class="form-control" value="{$settingsValues.SITE_NAME|escape}">
					</div>
					<div class="settings-form-row">
						<label class="form-label" for="siteVisibilitySelect">{'Site visibility'|adminT}</label>
						<select name="SITE_VISIBILITY" class="form-select" id="siteVisibilitySelect">
							<option value="public"{if $settingsValues.SITE_VISIBILITY != 'members_only'} selected{/if}>{'Open to everyone'|adminT}</option>
							<option value="members_only"{if $settingsValues.SITE_VISIBILITY == 'members_only'} selected{/if}>{'Members only'|adminT}</option>
						</select>
					</div>
					<div id="membersOnlySettings"{if $settingsValues.SITE_VISIBILITY != 'members_only'} style="display:none"{/if}>
						<div class="settings-form-row">
							<label class="form-label" for="memberApproval">{'Member approval'|adminT}</label>
							<select name="MEMBER_APPROVAL" id="memberApproval" class="form-select">
								<option value="auto"{if $settingsValues.MEMBER_APPROVAL != 'manual'} selected{/if}>{'Auto approve (when registered)'|adminT}</option>
								<option value="manual"{if $settingsValues.MEMBER_APPROVAL == 'manual'} selected{/if}>{'Admin approve (manual)'|adminT}</option>
							</select>
						</div>
						<div class="settings-form-row">
							<label class="form-label" for="gateTitle">{'Gate title'|adminT}</label>
							<div><input type="text" name="GATE_TITLE" id="gateTitle" class="form-control" value="{$settingsValues.GATE_TITLE|escape}" placeholder="{'Members only'|adminT}"><div class="form-text">{'Shown as the main headline on the members-only gate screen.'|adminT}</div></div>
						</div>
						<div class="settings-form-row">
							<label class="form-label" for="gateFeatures">{'Gate features'|adminT}</label>
							<div><textarea name="GATE_FEATURES" id="gateFeatures" class="form-control" rows="3" placeholder="Antalya içi aynı gün ücretsiz teslimat&#10;₺1.500+ kargo bedava (Türkiye geneli)&#10;Eczacı ve tedarikçilere özel çözümler">{$settingsValues.GATE_FEATURES|escape}</textarea><div class="form-text">{'Each line will be shown as a feature with a check icon.'|adminT}</div></div>
						</div>
					</div>
					<div class="settings-form-row">
						<label class="form-label" for="shopCurrency">{$settingsKeys.SHOP_CURRENCY.label|adminT|escape}</label>
						<div>
							<select name="SHOP_CURRENCY" id="shopCurrency" class="form-select">
								{foreach $currencyOptions as $currency}
								<option value="{$currency.code|escape}"{if $settingsValues.SHOP_CURRENCY == $currency.code} selected{/if}>{$currency.label|escape} ({$currency.symbol|escape})</option>
								{/foreach}
							</select>
							<div class="form-text">{'Manage currencies'|adminT}: <a href="{$adminUrl}currencies">{$shopCurrencyLabel|escape}</a></div>
						</div>
					</div>
					<div class="settings-form-row">
						<label class="form-label" for="defaultLanguage">{$settingsKeys.DEFAULT_LANG.label|adminT|escape}</label>
						<select name="DEFAULT_LANG" id="defaultLanguage" class="form-select">
							{foreach $languageOptions as $language}
							<option value="{$language.code|escape}"{if $settingsValues.DEFAULT_LANG == $language.code} selected{/if}>{$language.label|escape}</option>
							{/foreach}
						</select>
					</div>
					<div class="settings-form-row">
						<label class="form-label">{'Tax rates (VAT)'|adminT}</label>
						<div><a href="{$adminUrl}taxes" class="btn btn-sm btn-outline-secondary">{'Manage tax rates'|adminT}</a><div class="form-text mt-2">{'Add or edit VAT rates used on products (e.g. 1%, 10%, 20%).'|adminT}</div></div>
					</div>
					<input type="hidden" name="SHOW_PRICES" value="0">
					<div class="settings-form-row settings-form-row--switch">
						<div class="form-label">{'Show prices'|adminT}</div>
						<div class="form-check form-switch mb-0">
						<input class="form-check-input" type="checkbox" name="SHOW_PRICES" value="1" id="showPrices"{if $settingsValues.SHOW_PRICES|default:'' == '1' || ($settingsValues.SHOW_PRICES|default:'' == '' && $settingsValues.PRICE_MEMBERS_ONLY|default:'' != '1')} checked{/if}>
						<label class="form-check-label" for="showPrices">{'Show prices'|adminT}</label>
						<div class="form-text">{'When prices are hidden, the price is left blank and add to cart is removed.'|adminT}</div>
						</div>
					</div>
					<div class="settings-form-row settings-form-row--last">
						<div class="form-label">{'Who can see hidden prices'|adminT}</div>
						<div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="PRICE_AUDIENCE" id="priceAudienceAll" value="all"{if $settingsValues.PRICE_AUDIENCE|default:'all' != 'members'} checked{/if}>
							<label class="form-check-label" for="priceAudienceAll">{'Hide prices from everyone'|adminT}</label>
						</div>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="PRICE_AUDIENCE" id="priceAudienceMembers" value="members"{if $settingsValues.PRICE_AUDIENCE|default:'' == 'members'} checked{/if}>
							<label class="form-check-label" for="priceAudienceMembers">{'Only members can see prices'|adminT}</label>
						</div>
						<div class="form-text">{'Applies when prices are hidden. Members still see the price and can add to cart. Guests see neither.'|adminT}</div>
						</div>
					</div>
				</div>

				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="gift"></i></span>
	<h5 class="mb-0 fw-bold">{'Gift wrap'|adminT}</h5>
</div>
					<div class="settings-form-row">
						<div class="form-label">{$settingsKeys.GIFT_WRAP_ENABLED.label|adminT|escape}</div>
						<div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input" id="giftWrapEnabled" name="GIFT_WRAP_ENABLED" value="1"{if $settingsValues.GIFT_WRAP_ENABLED|default:'0' == '1'} checked{/if}><label class="form-check-label" for="giftWrapEnabled">{'Gift wrap'|adminT}</label></div>
					</div>
					<div class="settings-form-row settings-form-row--last">
						<label class="form-label" for="giftWrapFee">{$settingsKeys.GIFT_WRAP_FEE.label|adminT|escape}</label>
						<div><input type="text" id="giftWrapFee" name="GIFT_WRAP_FEE" class="form-control" value="{$settingsValues.GIFT_WRAP_FEE|default:'0'|escape}" inputmode="decimal"><div class="form-text">{'0 = free gift wrap. Shown at checkout when enabled.'|adminT}</div></div>
					</div>
				</div>

				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="store"></i></span>
	<h5 class="mb-0 fw-bold">{'Store status'|adminT}</h5>
</div>
					<input type="hidden" name="SHOP_ACTIVE" value="0">
					<div class="form-check form-switch mb-3">
						<input class="form-check-input" type="checkbox" name="SHOP_ACTIVE" value="1" id="shopActiveSwitch"{if $settingsValues.SHOP_ACTIVE != '0'} checked{/if}>
						<label class="form-check-label" for="shopActiveSwitch">{'Store is active (open to visitors)'|adminT}</label>
					</div>
					<p class="small text-muted mb-3">{'When the store is closed, visitors see the maintenance message below. Admin panel always stays accessible.'|adminT}</p>

					<div class="mb-3">
						<label class="form-label">{$settingsKeys.SHOP_MAINTENANCE_MESSAGE.label|adminT|escape}</label>
						<textarea name="SHOP_MAINTENANCE_MESSAGE" class="form-control wysiwyg-editor" rows="8">{$settingsValues.SHOP_MAINTENANCE_MESSAGE|escape}</textarea>
						<div class="form-text">{'Shown on the storefront when the store is closed.'|adminT}</div>
					</div>

					<div class="mb-0">
						<label class="form-label">{$settingsKeys.SHOP_MAINTENANCE_IPS.label|adminT|escape}</label>
						<textarea name="SHOP_MAINTENANCE_IPS" class="form-control" rows="4" placeholder="127.0.0.1&#10;192.168.1.10">{$settingsValues.SHOP_MAINTENANCE_IPS|escape}</textarea>
						<div class="form-text">{'One IP per line. These addresses can browse the store even when it is closed.'|adminT} {'Your current IP:'|adminT} <code>{$currentClientIp|escape}</code></div>
					</div>
				</div>
			</div>

			<div class="settings-tab-panel{if $settingsTab != 'contact'} d-none{/if}">
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="contact"></i></span>
	<h5 class="mb-0 fw-bold">{'Contact details'|adminT}</h5>
</div>
					<div class="mb-3">
						<label class="form-label">{$settingsKeys.CONTACT_EMAIL.label|adminT|escape}</label>
						<input type="email" name="CONTACT_EMAIL" class="form-control" value="{$settingsValues.CONTACT_EMAIL|escape}">
						<div class="form-text">{'If you use PHP mail(), this email is used as the sender address.'|adminT}</div>
					</div>
					<div class="row g-3 mb-0">
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.CONTACT_PHONE.label|adminT|escape}</label>
							<input type="text" name="CONTACT_PHONE" class="form-control" value="{$settingsValues.CONTACT_PHONE|escape}">
						</div>
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.CONTACT_PHONE_TEL.label|adminT|escape}</label>
							<input type="text" name="CONTACT_PHONE_TEL" class="form-control" value="{$settingsValues.CONTACT_PHONE_TEL|escape}" placeholder="+905551234567">
						</div>
					</div>
				</div>

				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="map-pin"></i></span>
	<h5 class="mb-0 fw-bold">{'Store address'|adminT}</h5>
</div>
					<div class="mb-3">
						<label class="form-label">{$settingsKeys.CONTACT_ADDRESS.label|adminT|escape}</label>
						<textarea name="CONTACT_ADDRESS" class="form-control" rows="3" placeholder="{'Street, building, district...'|adminT}">{$settingsValues.CONTACT_ADDRESS|escape}</textarea>
						<div class="form-text">{'The contact page map uses this address automatically.'|adminT}</div>
					</div>
					<div class="mb-3">
						<label class="form-label">{$settingsKeys.CONTACT_MAP_EMBED.label|adminT|escape}</label>
						<textarea name="CONTACT_MAP_EMBED" class="form-control" rows="3" placeholder="https://www.google.com/maps/embed?pb=...">{$settingsValues.CONTACT_MAP_EMBED|default:''|escape}</textarea>
						<div class="form-text">{'Leave blank to pin the store address. If the pin is wrong, paste the embed code from Google Maps: Share, then Embed a map.'|adminT}</div>
					</div>
					<div class="row g-3 mb-3">
						<div class="col-md-4">
							<label class="form-label">{$settingsKeys.CONTACT_CITY.label|adminT|escape}</label>
							<input type="text" name="CONTACT_CITY" class="form-control" value="{$settingsValues.CONTACT_CITY|escape}">
						</div>
						<div class="col-md-4">
							<label class="form-label">{$settingsKeys.POSTAL_CODE.label|adminT|escape}</label>
							<input type="text" name="POSTAL_CODE" class="form-control" value="{$settingsValues.POSTAL_CODE|escape}">
						</div>
						<div class="col-md-4">
							<label class="form-label">{$settingsKeys.CONTACT_COUNTRY.label|adminT|escape}</label>
							<input type="text" name="CONTACT_COUNTRY" class="form-control" value="{$settingsValues.CONTACT_COUNTRY|escape}">
						</div>
					</div>
					<div class="row g-3 mb-0">
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.OPEN_HOUR.label|adminT|escape}</label>
							<input type="time" name="OPEN_HOUR" class="form-control" value="{$settingsValues.OPEN_HOUR|default:'09:00'|escape}">
						</div>
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.CLOSE_HOUR.label|adminT|escape}</label>
							<input type="time" name="CLOSE_HOUR" class="form-control" value="{$settingsValues.CLOSE_HOUR|default:'18:00'|escape}">
						</div>
					</div>
				</div>

				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="share-2"></i></span>
	<h5 class="mb-0 fw-bold">{'Social media links'|adminT}</h5>
</div>
					<p class="small text-muted mb-3">{'Used in the site footer and schema markup. Leave blank to hide.'|adminT}</p>
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.FACEBOOK_LINK.label|adminT|escape}</label>
							<input type="url" name="FACEBOOK_LINK" class="form-control" value="{$settingsValues.FACEBOOK_LINK|escape}" placeholder="https://facebook.com/...">
						</div>
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.INSTAGRAM_LINK.label|adminT|escape}</label>
							<input type="url" name="INSTAGRAM_LINK" class="form-control" value="{$settingsValues.INSTAGRAM_LINK|escape}" placeholder="https://instagram.com/...">
						</div>
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.X_LINK.label|adminT|escape}</label>
							<input type="url" name="X_LINK" class="form-control" value="{$settingsValues.X_LINK|escape}" placeholder="https://x.com/...">
						</div>
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.YOUTUBE_LINK.label|adminT|escape}</label>
							<input type="url" name="YOUTUBE_LINK" class="form-control" value="{$settingsValues.YOUTUBE_LINK|escape}" placeholder="https://youtube.com/...">
						</div>
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.LINKEDIN_LINK.label|adminT|escape}</label>
							<input type="url" name="LINKEDIN_LINK" class="form-control" value="{$settingsValues.LINKEDIN_LINK|escape}" placeholder="https://linkedin.com/...">
						</div>
						<div class="col-md-6">
							<label class="form-label">{$settingsKeys.PINTEREST_LINK.label|adminT|escape}</label>
							<input type="url" name="PINTEREST_LINK" class="form-control" value="{$settingsValues.PINTEREST_LINK|escape}" placeholder="https://pinterest.com/...">
						</div>
						<div class="col-md-6 mb-0">
							<label class="form-label">{$settingsKeys.TIKTOK_LINK.label|adminT|escape}</label>
							<input type="url" name="TIKTOK_LINK" class="form-control" value="{$settingsValues.TIKTOK_LINK|escape}" placeholder="https://tiktok.com/...">
						</div>
					</div>
				</div>
			</div>

			<div class="settings-tab-panel{if $settingsTab != 'email'} d-none{/if}">
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="mail"></i></span>
	<h5 class="mb-0 fw-bold">{'Email delivery'|adminT}</h5>
</div>
					<div class="mb-3">
						<label class="form-label">{$settingsKeys.MAIL_DRIVER.label|adminT|escape}</label>
						<select name="MAIL_DRIVER" class="form-select" id="mailDriverSelect">
							<option value="mail" {if $settingsValues.MAIL_DRIVER != 'smtp'}selected{/if}>{'PHP mail() - Server mail system'|adminT}</option>
							<option value="smtp" {if $settingsValues.MAIL_DRIVER == 'smtp'}selected{/if}>{'SMTP - External mail server'|adminT}</option>
						</select>
					</div>

					{if $mailConfigured}
					<div class="alert alert-success py-2 small">
						{if $usesSmtp}{'SMTP configuration is ready.'|adminT}{else}{'Sender email is set for PHP mail().'|adminT}{/if}
					</div>
					{else}
					<div class="alert alert-warning py-2 small">
						{if $usesSmtp}{'Complete SMTP settings (host, user, password).'|adminT}{else}{'Enter a contact email for PHP mail().'|adminT}{/if}
					</div>
					{/if}

					<div id="smtpFields" {if $settingsValues.MAIL_DRIVER != 'smtp'}style="display:none"{/if}>
						<div class="row g-3">
							<div class="col-md-8">
								<label class="form-label">{$settingsKeys.SMTP_HOST.label|adminT|escape}</label>
								<input type="text" name="SMTP_HOST" class="form-control" value="{$settingsValues.SMTP_HOST|escape}" placeholder="mail.example.com">
							</div>
							<div class="col-md-4">
								<label class="form-label">{$settingsKeys.SMTP_PORT.label|adminT|escape}</label>
								<input type="text" name="SMTP_PORT" class="form-control" value="{$settingsValues.SMTP_PORT|escape}" placeholder="465">
							</div>
							<div class="col-md-6">
								<label class="form-label">{$settingsKeys.SMTP_USER.label|adminT|escape}</label>
								<input type="email" name="SMTP_USER" class="form-control" value="{$settingsValues.SMTP_USER|escape}" placeholder="sales@example.com">
							</div>
							<div class="col-md-6">
								<label class="form-label">{$settingsKeys.SMTP_PASS.label|adminT|escape}</label>
								<input type="password" name="SMTP_PASS" class="form-control" value="" placeholder="{if $settingsValues.SMTP_PASS}********{else}{'SMTP password'|adminT}{/if}" autocomplete="new-password">
								<div class="form-text">{'Leave blank to keep the current password.'|adminT}</div>
							</div>
							<div class="col-md-4">
								<label class="form-label">{$settingsKeys.SMTP_ENCRYPTION.label|adminT|escape}</label>
								<select name="SMTP_ENCRYPTION" class="form-select">
									<option value="ssl" {if $settingsValues.SMTP_ENCRYPTION == 'ssl'}selected{/if}>SSL (465)</option>
									<option value="tls" {if $settingsValues.SMTP_ENCRYPTION == 'tls'}selected{/if}>TLS (587)</option>
									<option value="none" {if $settingsValues.SMTP_ENCRYPTION == 'none'}selected{/if}>{'None'|adminT}</option>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label">{$settingsKeys.SMTP_FROM_EMAIL.label|adminT|escape}</label>
								<input type="email" name="SMTP_FROM_EMAIL" class="form-control" value="{$settingsValues.SMTP_FROM_EMAIL|escape}" placeholder="sales@example.com">
							</div>
							<div class="col-md-4">
								<label class="form-label">{$settingsKeys.SMTP_FROM_NAME.label|adminT|escape}</label>
								<input type="text" name="SMTP_FROM_NAME" class="form-control" value="{$settingsValues.SMTP_FROM_NAME|escape}" placeholder="{'Site name'|adminT}">
							</div>
						</div>
					</div>

					<div id="phpMailHint" class="text-muted small mt-2" {if $settingsValues.MAIL_DRIVER == 'smtp'}style="display:none"{/if}>
						{'On local stacks like WAMP/XAMPP, PHP mail() usually fails. Use production hosting or SMTP.'|adminT}
					</div>
				</div>

				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="file-text"></i></span>
	<h5 class="mb-0 fw-bold">{'Email template'|adminT}</h5>
</div>
					<p class="small text-muted mb-3">{'All outgoing emails use the same layout: fixed header and footer, with dynamic content in the middle. Order notifications, welcome emails, campaigns and test mails all share this structure.'|adminT}</p>

					<div class="mb-3">
						<label class="form-label">{$settingsKeys.MAIL_HEADER.label|adminT|escape}</label>
						<textarea name="MAIL_HEADER" class="form-control wysiwyg-editor" rows="8">{$settingsValues.MAIL_HEADER|escape}</textarea>
						<div class="form-text">{'Shown at the top of every email. Default includes the store logo.'|adminT}</div>
					</div>

					<div class="alert alert-light border small mb-3">
						<strong>{'Middle content'|adminT}</strong> — {'Filled automatically per email (order text, password reset, campaign body, etc.). You do not edit it here.'|adminT}
					</div>

					<div class="mb-3">
						<label class="form-label">{$settingsKeys.MAIL_FOOTER.label|adminT|escape}</label>
						<textarea name="MAIL_FOOTER" class="form-control wysiwyg-editor" rows="8">{$settingsValues.MAIL_FOOTER|escape}</textarea>
						<div class="form-text">{'Shown at the bottom of every email. Default includes contact details.'|adminT}</div>
					</div>

					<div class="mb-0">
						<label class="form-label">{'Layout placeholders'|adminT}</label>
						<div class="small">{foreach $mailLayoutPlaceholders as $ph}<code class="me-2">{$ph|escape}</code>{/foreach}</div>
					</div>
				</div>
			</div>

			<div class="settings-tab-panel{if $settingsTab != 'orders'} d-none{/if}">
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="hash"></i></span>
	<h5 class="mb-0 fw-bold">{'Order number'|adminT}</h5>
</div>
					<p class="small text-muted">{'Store, POS and online orders use the same numbering rule. Set a prefix (ECZ, EST, etc.) to distinguish sites.'|adminT}</p>
					<div class="row g-3">
						<div class="col-md-3">
							<label class="form-label">{$settingsKeys.ORDER_REF_PREFIX.label|adminT|escape}</label>
							<input type="text" name="ORDER_REF_PREFIX" class="form-control" maxlength="12"
								value="{$settingsValues.ORDER_REF_PREFIX|escape}" placeholder="{'e.g. ECZ, EST'|adminT}">
							<div class="form-text">{'Optional. Letters and digits only.'|adminT}</div>
						</div>
						<div class="col-md-5">
							<label class="form-label">{$settingsKeys.ORDER_REF_SUFFIX_MODE.label|adminT|escape}</label>
							<select name="ORDER_REF_SUFFIX_MODE" class="form-select" id="orderRefModeSelect">
								{foreach $orderRefModes as $modeKey => $modeLabel}
								<option value="{$modeKey|escape}"{if $orderRefActiveMode == $modeKey} selected{/if}>{$modeLabel|adminT|escape}</option>
								{/foreach}
							</select>
						</div>
						<div class="col-md-4" id="orderRefPadWrap">
							<label class="form-label">{$settingsKeys.ORDER_REF_PAD.label|adminT|escape}</label>
							<input type="number" min="3" max="10" name="ORDER_REF_PAD" class="form-control"
								value="{$settingsValues.ORDER_REF_PAD|default:5|escape}">
						</div>
					</div>
					<div class="alert alert-light border small mt-3 mb-0">
						<strong>{'Example:'|adminT}</strong> <code id="orderRefPreviewCode" data-next-id="{$orderRefNextId|escape}">{$orderRefPreview|escape}</code>
						<span class="text-muted ms-2">{'The next order number will look like this.'|adminT}</span>
					</div>
				</div>
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="message-square-check"></i></span>
	<h5 class="mb-0 fw-bold">{'Checkout success note'|adminT}</h5>
</div>
					<p class="small text-muted">{'Shown on the payment accepted page as a success message.'|adminT}</p>
					<textarea name="ORDER_SUCCESS_NOTE" class="form-control" rows="3" maxlength="500" placeholder="Siparişler aynı gün saat 16:00'a kadar kargoya verilir">{$settingsValues.ORDER_SUCCESS_NOTE|escape}</textarea>
				</div>
			</div>

			<div class="settings-tab-panel{if $settingsTab != 'returns'} d-none{/if}">
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="refresh-ccw"></i></span>
	<h5 class="mb-0 fw-bold">{'Returns'|adminT}</h5>
</div>
					<div class="settings-form-row settings-form-row--last">
						<label class="form-label" for="returnRequestDays">{$settingsKeys.RETURN_REQUEST_DAYS.label|adminT|escape}</label>
						<div><input type="number" min="0" max="365" id="returnRequestDays" name="RETURN_REQUEST_DAYS" class="form-control" value="{$settingsValues.RETURN_REQUEST_DAYS|escape}"><div class="form-text">{'Customers can open return requests only for <strong>delivered</strong> orders within this many days after delivery. 0 = disabled.'|adminT nofilter}</div></div>
					</div>
				</div>
			</div>

			<div class="settings-tab-panel{if $settingsTab != 'payment'} d-none{/if}">
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="credit-card"></i></span>
	<h5 class="mb-0 fw-bold">{'Payment'|adminT}</h5>
</div>
					<p class="small text-muted">{'Default payment and cargo are pre-selected at checkout. For you products appear on the cart page.'|adminT}</p>
					<div class="settings-form-row">
						<label class="form-label" for="defaultPaymentMethod">{$settingsKeys.DEFAULT_PAYMENT_METHOD.label|adminT|escape}</label>
						<select name="DEFAULT_PAYMENT_METHOD" id="defaultPaymentMethod" class="form-select">
							<option value="">{'Select'|adminT}</option>
							{foreach $paymentMethods as $method}
							<option value="{$method.id|escape}"{if $settingsValues.DEFAULT_PAYMENT_METHOD == $method.id} selected{/if}>{$method.label|escape}</option>
							{/foreach}
						</select>
					</div>
					<div class="settings-form-row">
						<label class="form-label" for="defaultCargo">{$settingsKeys.DEFAULT_CARGO_ID.label|adminT|escape}</label>
						<select name="DEFAULT_CARGO_ID" id="defaultCargo" class="form-select">
							<option value="0">{'Select'|adminT}</option>
							{foreach $cargoCompanies as $cargoRow}
							<option value="{$cargoRow.id_cargo}"{if $settingsValues.DEFAULT_CARGO_ID == $cargoRow.id_cargo} selected{/if}>{$cargoRow.name|escape}</option>
							{/foreach}
						</select>
					</div>
					<div class="settings-form-row settings-form-row--last">
						<label class="form-label" for="defaultCargoDay">{$settingsKeys.CARGO_DAY.label|adminT|escape}</label>
						<div>
							<input type="number" min="0" step="1" id="defaultCargoDay" name="CARGO_DAY" class="form-control" value="{$settingsValues.CARGO_DAY|default:0|escape}">
							<div class="form-text">{'Applies when the product lead time is 0. Set to 0 to hide the default dispatch time.'|adminT|escape}</div>
						</div>
					</div>
				</div>
				<div class="integration-card mb-4" id="sanaOzelPicker" data-search-url="{$productSearchUrl|escape}" data-token="{$adminToken|escape}">
					<div class="settings-form-row settings-form-row--last">
						<div class="form-label">{'For you products'|adminT}</div>
						<div>
							<p class="small text-muted mb-3">{'These products are shown in the For you tab on the cart page.'|adminT}</p>
							<input type="hidden" name="SANA_OZEL_PRODUCT_IDS" id="sanaOzelIds" value="{$settingsValues.SANA_OZEL_PRODUCT_IDS|escape}">
							<label class="form-label" for="sanaOzelSearch">{'Search products...'|adminT}</label>
							<input type="search" class="form-control mb-2" id="sanaOzelSearch" placeholder="{'Search products...'|adminT}" autocomplete="off">
							<div id="sanaOzelResults" class="mb-3"></div>
							<ul class="list-group" id="sanaOzelList">
						{foreach $sanaOzelProducts as $p}
						<li class="list-group-item d-flex justify-content-between align-items-center" data-id="{$p.id_product}">
							<span><strong>#{$p.id_product}</strong> {$p.product_name|escape} <span class="text-muted small">{$p.price_formatted|escape}</span></span>
							<button type="button" class="btn btn-sm btn-outline-danger" data-remove-sana>×</button>
						</li>
						{/foreach}
							</ul>
						</div>
					</div>
				</div>
			</div>

			<div class="settings-tab-panel{if $settingsTab != 'debug'} d-none{/if}">
				<div class="integration-card mb-4">
					<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="bug"></i></span>
	<h5 class="mb-0 fw-bold">{'Debugging'|adminT}</h5>
</div>
					<div class="settings-form-row settings-form-row--last">
						<label class="form-label" for="perfDebugMode">{'Error display'|adminT}</label>
						<div>
							<select class="form-select" id="perfDebugMode" name="perf_debug_mode">
								<option value="env"{if $perfDebugMode == 'env'} selected{/if}>{'Use env.php setting (currently:'|adminT} {if $perfEnvDebug}{'on'|adminT}{else}{'off'|adminT}{/if})</option>
								<option value="1"{if $perfDebugMode == '1'} selected{/if}>{'On — PHP errors on screen'|adminT}</option>
								<option value="0"{if $perfDebugMode == '0'} selected{/if}>{'Off — errors hidden, written to log file'|adminT}</option>
							</select>
							<div class="debug-mode-status">
								<span>{'Current status:'|adminT}</span>
								{if $perfDebugActive}<b class="debug-mode-status__warning"><i data-lucide="triangle-alert"></i> {'Debugging enabled'|adminT}</b>{else}<b class="debug-mode-status__safe"><i data-lucide="shield-check"></i> {'Production mode'|adminT}</b>{/if}
							</div>
							<p class="form-text mb-0">{'Turn error display off on a live store. Errors are still written to the PHP log.'|adminT}</p>
							{if $perfDebugActive}
								<a class="btn btn-outline-secondary btn-sm mt-2" href="{$adminUrl|escape}debug-error" target="_blank" rel="noopener">Hata sayfasını test et</a>
							{/if}
						</div>
					</div>
				</div>

				<div class="integration-card mb-4 debug-log-panel">
					<div class="debug-log-panel__head">
						<div><h2 class="h6">{'PHP error log'|adminT}</h2><p><code>logs/php-error.log</code></p></div>
						{if $phpErrorLog.exists}<span>{'Updated:'|adminT} {$phpErrorLog.modified|escape} · {$phpErrorLog.size|number_format:0:',':'.'} B</span>{/if}
					</div>
					{if $phpErrorLog.content}
						{if $phpErrorLog.truncated}<p class="debug-log-panel__notice"><i data-lucide="info"></i> {'Showing the most recent log records.'|adminT}</p>{/if}
						<pre class="debug-log-panel__content">{$phpErrorLog.content|escape}</pre>
					{elseif $phpErrorLog.exists}
						<div class="debug-log-panel__empty"><i data-lucide="circle-check"></i><span>{'The error log is currently empty.'|adminT}</span></div>
					{else}
						<div class="debug-log-panel__empty"><i data-lucide="file-warning"></i><span>{'No PHP error log has been created yet.'|adminT}</span></div>
					{/if}
				</div>
			</div>

			<div class="settings-savebar">
				<span><i data-lucide="circle-check"></i> {'Changes are saved securely.'|adminT}</span>
				<button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {'Save'|adminT}</button>
			</div>
		</form>

		{if $settingsTab == 'email'}
		<form method="post" class="mt-3 d-flex flex-wrap gap-2 align-items-end">
			<input type="hidden" name="testMail" value="1">
			<input type="hidden" name="token" value="{$adminToken}">
			<div style="min-width:220px;flex:1;">
				<label class="form-label small mb-1">{'Test email address'|adminT}</label>
				<input type="email" name="test_email" class="form-control form-control-sm" placeholder="{$settingsValues.CONTACT_EMAIL|escape}">
			</div>
			<div style="min-width:220px;flex:1;">
				<label class="form-label small mb-1">{'Email type'|adminT}</label>
				<select name="test_mail_type" class="form-select form-select-sm">
					{foreach $mailSampleTypes as $mailTypeKey => $mailTypeLabel}
					<option value="{$mailTypeKey|escape}">{$mailTypeLabel|adminT|escape}</option>
					{/foreach}
				</select>
			</div>
			<button type="submit" class="btn btn-outline-secondary btn-sm">{'Send test email'|adminT}</button>
		</form>
		{/if}
	</div>

	<div class="col-lg-4">
		{if $settingsTab == 'general'}
		<div class="integration-card">
			<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="lock"></i></span>
	<h5 class="mb-0 fw-bold">{'Read only'|adminT}</h5>
</div>
			<p class="small mb-2"><strong>{'Domain:'|adminT}</strong> {$readOnlySettings.DOMAIN|escape}</p>
			<p class="small mb-0"><strong>{'Folder:'|adminT}</strong> {$readOnlySettings.FOLDER|escape}</p>
			<p class="text-muted small mt-3 mb-0">{'Domain and folder must be changed directly in the database.'|adminT}</p>
		</div>
		<div class="integration-card mt-4">
			<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="code"></i></span>
	<h5 class="mb-0 fw-bold">{'Web API'|adminT}</h5>
</div>
			<p class="small text-muted mb-2">{'Partner API keys and permissions are managed on a separate page.'|adminT}</p>
			<a href="{$adminUrl}/api" class="btn btn-dark btn-sm">{'Go to API settings'|adminT}</a>
		</div>
		<div class="integration-card mt-4">
			<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="store"></i></span>
	<h5 class="mb-0 fw-bold">{'Store status'|adminT}</h5>
</div>
			{if $shopIsActive}
			<p class="small mb-0"><span class="badge text-bg-success">{'Active'|adminT}</span> {'Storefront is open to all visitors.'|adminT}</p>
			{else}
			<p class="small mb-0"><span class="badge text-bg-warning text-dark">{'Closed'|adminT}</span> {'Only allowed IPs can browse the store.'|adminT}</p>
			{/if}
		</div>
		{elseif $settingsTab == 'email'}
		<div class="integration-card">
			<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="file-text"></i></span>
	<h5 class="mb-0 fw-bold">{'Email template preview'|adminT}</h5>
</div>
			<p class="small text-muted mb-2">{'Sample email with current header and footer settings.'|adminT}</p>
			<div class="border rounded overflow-hidden bg-white" style="max-height:420px;overflow-y:auto;">
				<iframe title="{'Email template preview'|adminT|escape}" srcdoc="{$mailTemplatePreview|escape:'html'}" style="width:100%;height:380px;border:0;background:#fff;"></iframe>
			</div>
		</div>
		<div class="integration-card mt-4">
			<div class="integration-section__header d-flex align-items-center gap-3 mb-3">
	<span class="integration-section__number"><i data-lucide="info"></i></span>
	<h5 class="mb-0 fw-bold">{'Email info'|adminT}</h5>
</div>
			<ul class="small text-muted mb-0 ps-3">
				<li><strong>PHP mail():</strong> {'Hosting server mail() function'|adminT}</li>
				<li><strong>SMTP:</strong> {'External server such as frisay.com'|adminT}</li>
				<li>{'Test errors are now shown in detail'|adminT}</li>
				<li>{'SSL usually uses port 465'|adminT}</li>
			</ul>
		</div>
		{/if}
	</div>
</div>
{/if}
</section>

<script>
(function () {
	var settingsCatalogSearch = document.getElementById('settingsCatalogSearch');
	var settingsCatalogEmpty = document.getElementById('settingsCatalogEmpty');
	var settingsCards = document.querySelectorAll('[data-settings-card]');
	if (settingsCatalogSearch && settingsCards.length) {
		function filterSettingsCatalog() {
			var query = settingsCatalogSearch.value.trim().toLocaleLowerCase();
			var visible = 0;
			settingsCards.forEach(function (card) {
				var matches = !query || (card.getAttribute('data-settings-search') || '').toLocaleLowerCase().indexOf(query) !== -1;
				card.hidden = !matches;
				if (matches) visible++;
			});
			if (settingsCatalogEmpty) settingsCatalogEmpty.hidden = visible > 0;
		}
		settingsCatalogSearch.addEventListener('input', filterSettingsCatalog);
		settingsCatalogSearch.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') { settingsCatalogSearch.value = ''; filterSettingsCatalog(); settingsCatalogSearch.blur(); }
		});
	}

	var select = document.getElementById('mailDriverSelect');
	var smtpFields = document.getElementById('smtpFields');
	var phpHint = document.getElementById('phpMailHint');
	if (select) {
		select.addEventListener('change', function () {
			var isSmtp = select.value === 'smtp';
			smtpFields.style.display = isSmtp ? '' : 'none';
			phpHint.style.display = isSmtp ? 'none' : '';
		});
	}

	var siteVisSelect = document.getElementById('siteVisibilitySelect');
	var membersOnlyWrap = document.getElementById('membersOnlySettings');
	if (siteVisSelect && membersOnlyWrap) {
		siteVisSelect.addEventListener('change', function () {
			membersOnlyWrap.style.display = this.value === 'members_only' ? '' : 'none';
		});
	}

	var refMode = document.getElementById('orderRefModeSelect');
	var refPadWrap = document.getElementById('orderRefPadWrap');

	function syncRefPadVisibility() {
		if (!refMode || !refPadWrap) {
			return;
		}

		refPadWrap.style.display = (refMode.value === 'sequential' || refMode.value === 'order_id') ? '' : 'none';
	}

	if (refMode) {
		refMode.addEventListener('change', function () {
			syncRefPadVisibility();
			updateRefPreview();
		});
		syncRefPadVisibility();
	}

	var refPrefix = document.querySelector('input[name="ORDER_REF_PREFIX"]');
	var refPad = document.querySelector('input[name="ORDER_REF_PAD"]');
	var refPreview = document.getElementById('orderRefPreviewCode');

	function padOrderId(value, width) {
		var text = String(Math.max(1, parseInt(value, 10) || 1));
		width = Math.max(3, Math.min(10, parseInt(width, 10) || 5));
		while (text.length < width) {
			text = '0' + text;
		}
		return text;
	}

	function updateRefPreview() {
		if (!refMode || !refPreview || refMode.value !== 'order_id') {
			return;
		}
		var prefix = ((refPrefix && refPrefix.value) || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 12);
		var nextId = refPreview.getAttribute('data-next-id') || '1';
		refPreview.textContent = prefix + padOrderId(nextId, refPad ? refPad.value : 5);
	}

	if (refPrefix) {
		refPrefix.addEventListener('input', updateRefPreview);
	}
	if (refPad) {
		refPad.addEventListener('input', updateRefPreview);
	}
	updateRefPreview();

	var picker = document.getElementById('sanaOzelPicker');
	if (picker) {
		var idsInput = document.getElementById('sanaOzelIds');
		var listEl = document.getElementById('sanaOzelList');
		var searchEl = document.getElementById('sanaOzelSearch');
		var resultsEl = document.getElementById('sanaOzelResults');
		var searchUrl = picker.getAttribute('data-search-url') || '';
		var token = picker.getAttribute('data-token') || '';
		var timer = null;
		var items = [];

		listEl.querySelectorAll('[data-id]').forEach(function (row) {
			var id = Number(row.getAttribute('data-id') || 0);
			if (id > 0) {
				items.push({
					id_product: id,
					product_name: (row.querySelector('span') ? row.querySelector('span').textContent : '').trim(),
					price_formatted: ''
				});
			}
		});

		function escapeHtml(value) {
			return String(value)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		}

		function syncIds() {
			idsInput.value = items.map(function (item) { return item.id_product; }).join(',');
		}

		function renderList() {
			if (!items.length) {
				listEl.innerHTML = '<li class="list-group-item text-muted small">Henüz ürün eklenmedi.</li>';
				syncIds();
				return;
			}
			listEl.innerHTML = items.map(function (item) {
				return '<li class="list-group-item d-flex justify-content-between align-items-center" data-id="' + item.id_product + '">'
					+ '<span><strong>#' + item.id_product + '</strong> ' + escapeHtml(item.product_name || '') + ' <span class="text-muted small">' + escapeHtml(item.price_formatted || '') + '</span></span>'
					+ '<button type="button" class="btn btn-sm btn-outline-danger" data-remove-sana>×</button></li>';
			}).join('');
			syncIds();
		}

		function addItem(item) {
			var id = Number(item.id_product || 0);
			if (!id) {
				return;
			}
			for (var i = 0; i < items.length; i++) {
				if (Number(items[i].id_product) === id) {
					return;
				}
			}
			if (items.length >= 12) {
				return;
			}
			items.push({
				id_product: id,
				product_name: item.product_name || '',
				price_formatted: item.price_formatted || ''
			});
			renderList();
		}

		listEl.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-remove-sana]');
			if (!btn) {
				return;
			}
			var row = btn.closest('[data-id]');
			var id = row ? Number(row.getAttribute('data-id')) : 0;
			items = items.filter(function (item) { return Number(item.id_product) !== id; });
			renderList();
		});

		syncIds();
		if (picker.closest('form')) {
			picker.closest('form').addEventListener('submit', syncIds);
		}

		function renderSearch(list) {
			if (!list.length) {
				resultsEl.innerHTML = '';
				return;
			}
			resultsEl.innerHTML = '<div class="list-group">' + list.map(function (item) {
				return '<button type="button" class="list-group-item list-group-item-action py-2" data-add-sana="' + item.id_product + '">'
					+ '<strong>#' + item.id_product + '</strong> ' + escapeHtml(item.product_name || '')
					+ ' <span class="text-muted small">' + escapeHtml(item.price_formatted || '') + '</span></button>';
			}).join('') + '</div>';
			resultsEl.querySelectorAll('[data-add-sana]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					var id = Number(btn.getAttribute('data-add-sana'));
					list.forEach(function (row) {
						if (Number(row.id_product) === id) {
							addItem(row);
						}
					});
					resultsEl.innerHTML = '';
					searchEl.value = '';
				});
			});
		}

		searchEl.addEventListener('input', function () {
			if (timer) {
				clearTimeout(timer);
			}
			timer = setTimeout(function () {
				var q = searchEl.value.trim();
				if (q.length < 2) {
					resultsEl.innerHTML = '';
					return;
				}
				var url = searchUrl + (searchUrl.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(q) + '&token=' + encodeURIComponent(token);
				fetch(url, { credentials: 'same-origin' }).then(function (res) { return res.json(); }).then(function (data) {
					renderSearch((data && data.items) || []);
				}).catch(function () {
					resultsEl.innerHTML = '';
				});
			}, 280);
		});
	}
})();
</script>
