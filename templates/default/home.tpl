{assign var=msNewIds value=','}
{foreach $newProducts|default:[] as $np}{assign var=msNewIds value="{$msNewIds}{$np.id_product},"}{/foreach}

<div class="ms-home">
	{include file='./partials/ms-hero.tpl'}
	<div class="ms-container">
		<section class="nx-footer-benefits" aria-label="{'Store benefits'|translate}">
			<div class="nx-footer-benefits__grid">
				<div class="nx-footer-benefit">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h11v11H3zM14 10h4l3 3v5h-7z"/><circle cx="7.5" cy="19" r="1.5"/><circle cx="17.5" cy="19" r="1.5"/></svg>
					<span><strong>{if $freeShippingMin > 0}{'Free Shipping'|translate}{else}{'Delivery'|translate}{/if}</strong><small>{if $freeShippingMin > 0}{'Free shipping over'|translate} {Tools::displayPrice($freeShippingMin)}{else}{'Order Traking'|translate}{/if}</small></span>
				</div>
				<div class="nx-footer-benefit">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 1-6.4 2.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
					<span><strong>{'Easy Returns'|translate}</strong><small>{'Returns'|translate} · <a href="{$domain}returns">{'Learn more'|translate}</a></small></span>
				</div>
				<div class="nx-footer-benefit">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 18 0v5a2 2 0 0 1-2 2h-2v-7h4M3 12v5a2 2 0 0 0 2 2h2v-7H3Zm7 9h4"/></svg>
					<span><strong>{'Support'|translate}</strong><small>{$openHour|escape} – {$closeHour|escape}</small></span>
				</div>
				<div class="nx-footer-benefit">
					<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg>
					<span><strong>{'Secure payment'|translate}</strong><small>{'Secure payment info'|translate}</small></span>
				</div>
			</div>
		</section>
		{include file='./partials/ms-featured.tpl'}
		{include file='./partials/ms-categories.tpl'}

		{assign var=msGridProducts value=$featuredProducts|default:[]}
		{assign var=msGridMore value="`$domain`special"}
		{if $themeOptions.show_products|default:'1' == '1' && $msGridProducts|@count > 0}
			<section class="ms-section nx-trending nx-product-section" aria-labelledby="msTitleProducts">
			<div class="nx-trending__heading">
				<h2 id="msTitleProducts">{$themeOptions.title_products|default:'Öne Çıkan Ürünler'|escape}</h2>
				<a class="nx-trending__more" href="{$msGridMore|escape}">{'See More'|translate}<span aria-hidden="true">→</span></a>
			</div>
			{include file='./productList.tpl' products=$msGridProducts id='nxFeaturedRail'}
		</section>
		{/if}

		{if $hooks.home_promo_slider}
		<section class="ms-section ms-section--hook">{$hooks.home_promo_slider nofilter}</section>
		{/if}

		{if $themeOptions.show_deals|default:'1' == '1' && $dealProducts|default:[]|@count > 0}
		<section class="ms-section nx-trending nx-product-section" aria-labelledby="msTitleDeals">
			<div class="nx-trending__heading">
				<h2 id="msTitleDeals">{$themeOptions.title_deals|default:'Fırsatlar'|escape}</h2>
				<a class="nx-trending__more" href="{$msGridMore|escape}">{'See More'|translate}<span aria-hidden="true">→</span></a>
			</div>
			{include file='./productList.tpl' products=$dealProducts id='msDealsRail'}
		</section>
		{/if}

		{if $hooks.home_bottom}
		<section class="ms-section ms-section--hook">{$hooks.home_bottom nofilter}</section>
		{/if}
	</div>
</div>
