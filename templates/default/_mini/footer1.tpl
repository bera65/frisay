{assign var=msFootLogo value=$siteLogos.footer|default:''}
{if $t4FooterLogo|default:'' != ''}{assign var=msFootLogo value=$t4FooterLogo}{/if}
{assign var=msCurrencies value=Currency::getAvailable()}

<footer class="ms-footer nx-footer" role="contentinfo">
	<div class="nx-footer__signup">
		<div class="ms-container">
			<div class="nx-footer__newsletter">
				<div class="nx-footer__newsletter-intro">
					<svg width="42" height="42" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>
					<div>
						<h2>{'Be the first to hear about offers'|translate}</h2>
						<p>{'Newsletter description'|translate}</p>
					</div>
				</div>
				<div class="nx-footer__newsletter-field">
					{if $hooks.footer}{$hooks.footer nofilter}{else}
					<form class="footer-newsletter nx-footer__form" id="footerNewsletterForm" data-api-url="{$domain}api/module.php?m=newsletter&amp;action=subscribe" method="post" action="#">
						<input type="hidden" name="token" value="{$token|escape}">
						<div class="input-group">
							<input type="email" name="email" class="form-control" placeholder="{'Enter your email'|translate}" required autocomplete="email" aria-label="{'Email address'|translate}">
							<button type="submit" class="btn btn-footer-submit">{'Subscribe to newsletter'|translate}</button>
						</div>
					</form>
					{/if}
				</div>
			</div>
		</div>
	</div>
	<div class="ms-container">
		<div class="nx-footer__grid">
			<div class="nx-footer__brand">
				<a href="{$domain}" class="nx-footer__logo" title="{$siteName|escape}">
					{if $msFootLogo != ''}<img src="{$msFootLogo|escape}?v={$minute|default:1}" alt="{$siteName|escape}" height="42" loading="lazy">{else}<span>{$siteName|escape}</span>{/if}
				</a>
				<p>{if $t4FooterText|default:'' != ''}{$t4FooterText|escape}{elseif $footerDescription|default:'' != ''}{$footerDescription|escape|truncate:180}{else}{'Footer description'|translate}{/if}</p>
				<ul class="nx-footer__social">
					{if $socialLinks.facebook}<li><a href="{$socialLinks.facebook|escape}" target="_blank" rel="noopener" aria-label="Facebook">f</a></li>{/if}
					{if $socialLinks.instagram}<li><a href="{$socialLinks.instagram|escape}" target="_blank" rel="noopener" aria-label="Instagram">◎</a></li>{/if}
					{if $socialLinks.x}<li><a href="{$socialLinks.x|escape}" target="_blank" rel="noopener" aria-label="X">𝕏</a></li>{/if}
					{if $socialLinks.youtube}<li><a href="{$socialLinks.youtube|escape}" target="_blank" rel="noopener" aria-label="YouTube">▶</a></li>{/if}
					{if $socialLinks.pinterest}<li><a href="{$socialLinks.pinterest|escape}" target="_blank" rel="noopener" aria-label="Pinterest">p</a></li>{/if}
				</ul>
			</div>

			<div class="nx-footer__col">
				<h3>{'Categories'|translate}</h3>
				<ul>
					{foreach $menuCategories as $cat name=footerCategories}
					{if $smarty.foreach.footerCategories.iteration > 6}{break}{/if}
					<li><a href="{$domain}{$cat.category_link|escape}">{$cat.category_name|escape}</a></li>
					{/foreach}
					<li><a href="{$domain}special">{'All Products'|translate}</a></li>
				</ul>
			</div>
			<div class="nx-footer__col">
				<h3>{'Customer Service'|translate}</h3>
				<ul>
					<li><a href="{$domain}my-account">{'Track Order'|translate}</a></li>
					<li><a href="{$domain}truck">{'Shipping & Delivery'|translate}</a></li>
					<li><a href="{$domain}returns">{'Return & Exchange'|translate}</a></li>
					<li><a href="{$domain}special">{'Campaigns'|translate}</a></li>
					<li><a href="{$domain}contact">{'Contact'|translate}</a></li>
					{if $hooks.footer_menu}{$hooks.footer_menu nofilter}{/if}
				</ul>
			</div>
			<div class="nx-footer__col">
				<h3>{'Get to Know Us'|translate}</h3>
				<ul>{foreach $cmsFooterLinks as $cmsLink}<li><a href="{$cmsLink.url|escape}">{$cmsLink.title|escape}</a></li>{foreachelse}<li><a href="{$domain}contact">{'About Us'|translate}</a></li>{/foreach}</ul>
			</div>
			<div class="nx-footer__col">
				<h3>{'Contact'|translate}</h3>
				{if $contactPhone}<div class="nx-footer__contact"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h4l2 5-3 2a14 14 0 0 0 7 7l2-3 5 2v4a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1Z"/></svg><a href="tel:{$contactPhoneTel|default:$contactPhone|escape}">{$contactPhone|escape}</a></div>{/if}
				{if $contactEmail}<div class="nx-footer__contact"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><a href="mailto:{$contactEmail|escape}">{$contactEmail|escape}</a></div>{/if}
				{if $contactAddress}<div class="nx-footer__contact"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><span>{$contactAddress|escape}</span></div>{/if}
			</div>
		</div>

		<div class="nx-footer__bottom">
			{if $msCurrencies|@count > 1}
			<form class="nx-footer__currency" method="get"><span class="nx-footer__currency-select"><select id="nxFooterCurrency" name="set_currency" onchange="this.form.submit()">{foreach $msCurrencies as $cur}<option value="{$cur|escape:'html'}"{if $cur == $displayCurrency} selected{/if}>{$cur|upper|escape}</option>{/foreach}</select><span aria-hidden="true">⌄</span></span></form>
			{else}<span></span>{/if}
			<span class="nx-footer__copyright">{if $t4Copyright|default:'' != ''}{$t4Copyright|escape}{else}&copy; {$year} {$siteName|escape}. {'All rights reserved.'|translate}{/if}</span>
			<div class="nx-footer__payments" aria-label="{'Payment logos'|translate}">
				<span title="Visa">VISA</span><span title="Mastercard">●●</span><span title="American Express">AMEX</span><span title="Troy">TROY</span>
			</div>
		</div>
	</div>
</footer>
