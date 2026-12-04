	<section class="admin-login-showcase" aria-label="{'Admin Panel'|adminT}">
		<div class="admin-login-showcase__bg" aria-hidden="true">
			<div class="admin-login-showcase__orb admin-login-showcase__orb--1"></div>
			<div class="admin-login-showcase__orb admin-login-showcase__orb--2"></div>
			<div class="admin-login-showcase__mesh"></div>
		</div>
		<div class="admin-login-showcase__inner">
			<div class="admin-login-showcase__brand">
				<img src="{$adminLogoUrl|escape}?v={$smarty.now}" alt="{$siteName|escape}" width="48" height="48">
				<div>
					<strong>{$siteName|escape}</strong>
					<span>{'Admin Panel'|adminT}</span>
				</div>
			</div>
			<div class="admin-login-showcase__copy">
				<p class="admin-login-showcase__eyebrow">{$fshopName|escape}</p>
				<h1>{'Manage your store with confidence'|adminT}</h1>
				<p>{'Products, orders, customers and analytics — all in one secure workspace.'|adminT}</p>
			</div>
			<ul class="admin-login-showcase__features">
				<li>
					<span class="admin-login-showcase__check" aria-hidden="true"></span>
					{'Encrypted admin sessions'|adminT}
				</li>
				<li>
					<span class="admin-login-showcase__check" aria-hidden="true"></span>
					{'Role-based access control'|adminT}
				</li>
				<li>
					<span class="admin-login-showcase__check" aria-hidden="true"></span>
					{'Real-time order notifications'|adminT}
				</li>
			</ul>
			<p class="admin-login-showcase__meta">
				<span class="admin-login-showcase__pulse" aria-hidden="true"></span>
				{'Secure administrator access'|adminT}
			</p>
		</div>
	</section>
