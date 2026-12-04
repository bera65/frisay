{assign var=msDisc value=0}
{if $p.has_discount}{assign var=msDisc value=Tools::getDiscount($p.old_price, $p.price)}{/if}
<article class="ms-card product-card{if !$p.in_stock} is-oos{/if}">
	<div class="ms-card__badges">
		{if $p.has_discount && $msDisc > 0}<span class="ms-tag ms-tag--sale">-%{$msDisc}</span>{/if}
		{if $p.label}<span class="ms-tag ms-tag--label">{$p.label|escape}</span>{elseif $msNew|default:false}<span class="ms-tag ms-tag--new">{'New'|translate}</span>{/if}
		{if !$p.in_stock}<span class="ms-tag ms-tag--oos">{'Out of Stock'|translate}</span>{/if}
	</div>

	<div class="ms-card__visual">
		<a class="ms-card__media" href="{$p.url|escape}" title="{$p.product_name|escape}">
			<img src="{$p.image_url|escape}" alt="{$p.product_name|escape}" width="400" height="400" decoding="async"{if $msEager|default:false} fetchpriority="high"{else} loading="lazy"{/if}>
		</a>
	</div>
	<button type="button" class="ms-card__act ms-card__favorite like-button toggle-favorite" data-id="{$p.id_product}" aria-label="{'Favorites'|translate}" title="{'Favorites'|translate}">
		<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
	</button>

	<div class="ms-card__body">
		{if $p.brand_name|default:'' != ''}<span class="ms-card__brand">{$p.brand_name|escape}</span>{/if}
		<h3 class="ms-card__title"><a href="{$p.url|escape}">{$p.product_name|escape}</a></h3>
		{if $p.review_count|default:0 > 0}
		<div class="ms-card__rating" aria-label="{$p.rating|string_format:'%.1f'} / 5">
			<span class="ms-stars" style="--ms-rating: {$p.rating|string_format:'%.1f'}"></span>
			<span class="ms-card__reviews">({$p.review_count})</span>
		</div>
		{/if}
		<div class="ms-card__price">
			<span class="ms-price">{$p.price_formatted}</span>
			{if $p.has_discount}<span class="ms-price-old">{$p.old_price_formatted}</span>{/if}
		</div>
	</div>
	<div class="ms-card__foot">
		<div class="ms-card__actions">
			<button type="button" class="ms-card__act ms-card__act--qv" data-ms-quickview="{$p.id_product}" aria-label="{'Quick view'|translate}" title="{'Quick view'|translate}">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>
			</button>
		</div>
		{if !$p.in_stock}
		<a href="{$p.url|escape}" class="ms-card__cart is-muted">{'Details'|translate}</a>
		{elseif $p.has_variations|default:false || $p.has_options|default:false}
		<a href="{$p.url|escape}" class="ms-card__cart">
			{'Select product options'|translate} <span aria-hidden="true">→</span>
		</a>
		{else}
		<button type="button" class="ms-card__cart addtocart" data-id="{$p.id_product}">
			{'Add to Cart'|translate} <span aria-hidden="true">→</span>
		</button>
		{/if}
	</div>
</article>
