{assign var=t4Discount value=0}
{if $oldPrice > 0}
{assign var=t4Discount value=Tools::getDiscount($oldPrice, $price)}
{/if}
{assign var=msRating value=$product.rating|default:0}
{assign var=msReviewCount value=$product.review_count|default:0}

<div class="ms-product t4-product">
	<div class="ms-product__toolbar">
		{include file='./partials/breadcrumb.tpl'}
		<nav class="ms-product__pager" aria-label="Ürün gezinme">
			{if $relatedProducts|@count > 1}
			<a href="{$relatedProducts[1].url|escape}" class="ms-icon-btn ms-icon-btn--soft" title="Önceki" aria-label="Önceki">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
			</a>
			{/if}
			<a href="{$domain}{$product.category_link|escape}" class="ms-icon-btn ms-icon-btn--soft" title="{'Categories'|translate}" aria-label="{'Categories'|translate}">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
			</a>
			{if $relatedProducts|@count > 0}
			<a href="{$relatedProducts[0].url|escape}" class="ms-icon-btn ms-icon-btn--soft" title="Sonraki" aria-label="Sonraki">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
			</a>
			{/if}
		</nav>
	</div>

	<div class="ms-product__main">
		<div class="ms-product__gallery">
			<div class="product-gallery ms-gallery{if $images|@count > 1} ms-gallery--thumbs{/if}" data-image-count="{$images|@count}">
				<div class="product-gallery__main ms-gallery__main">
					<div class="ms-gallery__tags">
						{if $t4Discount > 0}<span class="ms-tag ms-tag--sale">-%{$t4Discount}</span>{/if}
						{if $productLabel|default:'' != ''}<span class="ms-tag ms-tag--label">{$productLabel|escape}</span>{/if}
						{if !$inStock}<span class="ms-tag ms-tag--oos">{'Out of Stock'|translate}</span>{/if}
					</div>
					{if $images|@count > 1}
					<button type="button" class="product-gallery__nav product-gallery__nav--prev ms-gallery__nav" aria-label="{'Previous image'|translate}">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
					</button>
					{/if}
					<img id="main-display" fetchpriority="high" decoding="async" data-bs-toggle="modal" data-bs-target="#imageModal" class="ms-gallery__image cursorPointer" src="{$imageUrl|escape}" alt="{$productName|escape}" width="640" height="640">
					{if $images|@count > 1}
					<button type="button" class="product-gallery__nav product-gallery__nav--next ms-gallery__nav" aria-label="{'Next image'|translate}">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
					</button>
					{/if}
					<div class="ms-gallery__fabs">
						<button type="button" class="ms-icon-btn ms-icon-btn--float priceAllertButton alertButton" data-bs-toggle="modal" data-bs-target="#priceModal" data-id="{$product.id_product}" data-price="{$product.price}" aria-label="{'Price alert'|translate}" title="{'Price alert'|translate}">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/></svg>
						</button>
						<button type="button" class="ms-icon-btn ms-icon-btn--float" data-bs-toggle="modal" data-bs-target="#imageModal" aria-label="Büyüt">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="m21 3-7 7"/><path d="M9 21H3v-6"/><path d="m3 21 7-7"/></svg>
						</button>
					</div>
				</div>
				{if $images|@count > 1}
				<div class="product-gallery__thumbs ms-gallery__thumbs">
					{foreach $images as $img name=productGallery}
					<button type="button" class="product-gallery__thumb thumb-img{if $smarty.foreach.productGallery.first} active{/if}" data-image="{$img.url|escape}" data-index="{$smarty.foreach.productGallery.index}" aria-label="{$productName|escape} {$smarty.foreach.productGallery.iteration}">
						<img loading="lazy" src="{$img.url|escape}" alt="{$productName|escape}" width="84" height="84">
					</button>
					{/foreach}
				</div>
				{/if}
			</div>
		</div>

		<div class="ms-product__info">
			{if $product.category_name|default:'' != ''}<a href="{$domain}{$product.category_link|escape}" class="ms-product__category">{$product.category_name|escape}</a>{/if}
			{if $brandName}<a href="{$brandUrl|escape}" class="ms-product__brand">{$brandName|escape}</a>{/if}
			<h1 class="ms-product__title">{$productName|escape}</h1>

			<div class="ms-product__meta">
				<span class="ms-stars" style="--ms-rating:{$msRating|string_format:'%.1f'}" aria-hidden="true"></span>
				<a href="#productTabs" class="ms-product__reviews">{$msReviewCount} {'Reviews'|translate}</a>
				<span class="ms-product__stock{if $inStock} is-in{else} is-out{/if}">
					<span class="ms-dot" aria-hidden="true"></span>
					{if $inStock}{'In stock'|translate}{else}{'Out of Stock'|translate}{/if}
				</span>
			</div>
			{if $hooks.product_inf}<div class="ms-product__hook">{$hooks.product_inf nofilter}</div>{/if}

			<div class="ms-product__price product-price-block">
				<div class="current-price ms-product__current" id="productCurrentPrice" data-base-price="{$price}">{Tools::displayPrice($price)}</div>
				{if $oldPrice > 0}
				<div class="old-price ms-product__old" id="productOldPrice">{Tools::displayPrice($oldPrice)}</div>
				{if $t4Discount > 0}<span class="ms-product__save">-%{$t4Discount}</span>{/if}
				{/if}
			</div>
			{if $havale|default:0 > 0}
			<p class="ms-product__havale">{'Bank Transfer'|translate}: <strong>{Tools::displayPrice($price * (1 - $havale / 100))}</strong> <span>(%{$havale|string_format:"%g"} {'discount'|translate})</span></p>
			{/if}

			{if $shortDescription}
			<p class="ms-product__excerpt">{$shortDescription|escape}</p>
			{/if}

			<dl class="ms-product__specs">
				{if $brandName}
				<div><dt>{'Brand'|translate}</dt><dd><a href="{$brandUrl|escape}">{$brandName|escape}</a></dd></div>
				{/if}
				{if $stockCode}
				<div><dt>{'Stock Code'|translate}</dt><dd>{$stockCode|escape}</dd></div>
				{/if}
				<div><dt>{'Cargo'|translate}</dt><dd>{if $cargoPrice <= 0 || ($freeCargo > 0 && $price >= $freeCargo)}{'Free Shipping'|translate}{else}{Tools::displayPrice($cargoPrice)}{/if}</dd></div>
				{if $cargoDay|default:0 > 0}
				<div><dt>{'Cargo Day'|translate}</dt><dd>{$cargoDay} {'business days shipping'|translate}</dd></div>
				{/if}
			</dl>

			<div class="productCenter ms-product__center">
				{if $hasVariations}
				<div class="product-variations" id="productVariations" data-required-groups="{$variationGroups|@count}" data-select-hint="{'Select product options'|translate|escape}" data-out-hint="{'Out Of Stock'|translate|escape}">
					{foreach from=$variationGroups item=group name=varGroup}
					<div class="product-variation-group" role="radiogroup" aria-labelledby="variationLabel{$smarty.foreach.varGroup.index}">
						<div class="product-variation-label" id="variationLabel{$smarty.foreach.varGroup.index}">
							<span class="product-variation-name">{$group.name|escape}</span>
							<span class="product-variation-selected" data-group-label="{$group.name|escape}"></span>
						</div>
						<div class="product-variation-options">
							{foreach $group.values as $val}
							<button type="button" role="radio" aria-checked="false" class="product-variation-option" data-group="{$group.name|escape}" data-value="{$val|escape}">{$val|escape}</button>
							{/foreach}
						</div>
					</div>
					{/foreach}
					<p class="product-variation-summary d-none" id="variationSummary"></p>
					<p class="product-variation-hint" id="variationHint">{'Select product options'|translate}</p>
					<input type="hidden" id="selectedVariationId" value="0">
				</div>
				<script type="application/json" id="variationItemsData">{$variationItemsJson nofilter}</script>
				{/if}

				{if $hasOptions}
				<div class="product-options" id="productOptions" data-select-hint="{'Select product options'|translate|escape}">
					{foreach from=$optionGroups item=group}
					<div class="product-option-group" role="radiogroup" data-required="{if $group.required}1{else}0{/if}" data-group-name="{$group.name|escape}">
						<input type="hidden" class="product-option-input" name="options[{$group.name|escape}]" value="" data-group="{$group.name|escape}">
						<div class="product-variation-label">
							<span class="product-variation-name">{$group.name|escape}{if $group.required} *{/if}</span>
							<span class="product-variation-selected product-option-selected" data-group-label="{$group.name|escape}"></span>
						</div>
						<div class="product-variation-options">
							{foreach $group.values as $val}
							<button type="button" role="radio" aria-checked="false" class="product-variation-option product-option-btn" data-group="{$group.name|escape}" data-value="{$val|escape}">{$val|escape}</button>
							{/foreach}
						</div>
					</div>
					{/foreach}
					<p class="product-variation-hint" id="optionHint">{if $requiredOptionGroups|default:0 > 0}{'Select product options'|translate}{/if}</p>
				</div>
				{/if}

				{include file='./partials/cart-promo.tpl'}

				{if $inStock}
				<div class="ms-buy t4-product__actions">
					<div class="qty-picker ms-qty" id="qtyPicker">
						<button type="button" class="qty-btn" onclick="updateQty(-1)" aria-label="-">−</button>
						<input type="text" value="1" id="qty-input" class="qty-input" readonly data-max="{$stock}" aria-label="Adet">
						<button type="button" class="qty-btn" onclick="updateQty(1)" aria-label="+">+</button>
					</div>
					<button type="button" class="ms-btn ms-btn--primary ms-btn--lg ms-buy__cart cart-button addtocart t4-product__cart{if $hasVariations} requires-variation{/if}{if $hasOptions} requires-options{/if}" data-id="{$product.id_product}" data-variation="0"{if $hasVariations || $hasOptions} disabled{/if}>
						{'Add To Cart'|translate} <span aria-hidden="true">→</span>
					</button>
					<button type="button" class="ms-btn ms-btn--accent ms-btn--lg ms-buy__now addtocart{if $hasVariations} requires-variation{/if}{if $hasOptions} requires-options{/if}" data-id="{$product.id_product}" data-variation="0" data-buynow="1"{if $hasVariations || $hasOptions} disabled{/if}>
						{'Buy Now'|translate}
					</button>
					<button type="button" class="ms-icon-btn ms-icon-btn--outline ms-buy__fav like-button toggle-favorite{if $isFavorite} is-active active{/if}" data-id="{$product.id_product}" aria-label="{'Add to Favorites'|translate}" title="{'Add to Favorites'|translate}">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
					</button>
				</div>
				{else}
				<div class="ms-buy ms-buy--oos t4-product__actions">
					<button type="button" class="ms-btn ms-btn--muted ms-btn--lg" disabled>{'Out Of Stock'|translate}</button>
					<button type="button" class="ms-btn ms-btn--outline ms-btn--lg priceAllertButton alertButton" data-bs-toggle="modal" data-bs-target="#priceModal" data-id="{$product.id_product}" data-price="{$product.price}">{'Price alert'|translate}</button>
					<button type="button" class="ms-icon-btn ms-icon-btn--outline ms-buy__fav like-button toggle-favorite{if $isFavorite} is-active active{/if}" data-id="{$product.id_product}" aria-label="{'Add to Favorites'|translate}" title="{'Add to Favorites'|translate}">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
					</button>
				</div>
				{/if}

				{if $hooks.product_detail}
				<div class="product-detail-hook ms-product__hook">
					{$hooks.product_detail nofilter}
				</div>
				{/if}
			</div>

			<ul class="ms-product__trust">
				<li>
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
					{'Secure payment'|translate}
				</li>
				{if $freeCargo > 0}
				<li>
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
					{Tools::displayPrice($freeCargo)} {'Free shipping over'|translate}
				</li>
				{/if}
				<li>
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
					<a href="{$domain}returns">{'Returns'|translate}</a>
				</li>
			</ul>
		</div>
	</div>

	<div class="ms-tabs product-content-tabs">
		<ul class="nav ms-tabs__nav" id="productTabs" role="tablist">
			<li class="nav-item" role="presentation">
				<button class="nav-link active" data-bs-toggle="tab" data-bs-target="#description" type="button" role="tab">{'Description'|translate}</button>
			</li>
			{if $productVideoEmbed}
			<li class="nav-item" role="presentation">
				<button class="nav-link" data-bs-toggle="tab" data-bs-target="#video" type="button" role="tab">{'Video'|translate}</button>
			</li>
			{/if}
			{if $hooks.product_tab}{$hooks.product_tab nofilter}{/if}
		</ul>
		<div class="tab-content product-tab-content ms-tabs__body">
			<div class="tab-pane fade show active ms-richtext" id="description" role="tabpanel">
				{if $description}{$description nofilter}{elseif $shortDescription}<p>{$shortDescription|escape}</p>{/if}
			</div>
			<div class="tab-pane" id="video" role="tabpanel">
				{if $productVideoEmbed}
				<div class="product-video ratio ratio-16x9">
					<iframe src="{$productVideoEmbed|escape}" title="{$productName|escape}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>
				</div>
				{/if}
			</div>
			{if $hooks.product_tab_content}{$hooks.product_tab_content nofilter}{/if}
		</div>
	</div>

	{if $hooks.product}{$hooks.product nofilter}{/if}

	{if $relatedProducts|default:[]|@count > 0}
	<section class="ms-section ms-section--rail nx-trending nx-product-section">
		<div class="nx-trending__heading">
			<h2>{$relatedProductsTitle|default:'Benzer Ürünler'|escape}</h2>
			<a class="nx-trending__more" href="{$domain}{$product.category_link|escape}">{'See More'|translate}<span aria-hidden="true">→</span></a>
		</div>
		{include file='./productList.tpl' products=$relatedProducts id='msRelatedRail'}
	</section>
	{/if}

	{if $brandProducts|default:[]|@count > 0}
	<section class="ms-section ms-section--rail nx-trending nx-product-section">
		<div class="nx-trending__heading">
			<h2>{if $brandName}{$brandName|escape} {'brand products'|translate}{else}Benzer Ürünler{/if}</h2>
			<a class="nx-trending__more" href="{$brandUrl|escape}">{'See More'|translate}<span aria-hidden="true">→</span></a>
		</div>
		{include file='./productList.tpl' products=$brandProducts id='msBrandRail'}
	</section>
	{/if}
</div>

{if $inStock}
<div class="t4-sticky-buy ms-sticky-buy" id="t4StickyBuy" aria-hidden="true">
	<div class="ms-container ms-sticky-buy__inner">
		<div class="ms-sticky-buy__info">
			<img src="{$imageUrl|escape}" alt="{$productName|escape}" class="ms-sticky-buy__img" id="t4StickyBuyImg" width="48" height="48">
			<div class="ms-sticky-buy__meta">
				<strong>{$productName|escape}</strong>
				{if $brandName}<span>{$brandName|escape}</span>{/if}
			</div>
		</div>
		<div class="ms-sticky-buy__actions">
			<div class="ms-sticky-buy__price" id="t4StickyBuyPrice">{Tools::displayPrice($price)}</div>
			<button type="button" class="ms-btn ms-btn--primary t4-sticky-buy__cart addtocart{if $hasVariations} requires-variation{/if}{if $hasOptions} requires-options{/if}" data-id="{$product.id_product}" data-variation="0"{if $hasVariations || $hasOptions} disabled{/if}>
				{'Add To Cart'|translate} <span aria-hidden="true">→</span>
			</button>
		</div>
	</div>
</div>
{/if}

<div class="modal fade ms-lightbox" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title fs-6" id="imageModalLabel">{$productName|escape}</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|translate}"></button>
			</div>
			<div class="modal-body product-lightbox">
				{if $images|@count > 1}
				<button type="button" class="product-lightbox__nav product-lightbox__nav--prev" id="imageModalPrev" aria-label="{'Previous image'|translate}">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
				</button>
				{/if}
				<img id="modal-display" src="{$imageUrl|escape}" class="imageFull" alt="{$productName|escape}">
				{if $images|@count > 1}
				<button type="button" class="product-lightbox__nav product-lightbox__nav--next" id="imageModalNext" aria-label="{'Next image'|translate}">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
				</button>
				<div class="product-lightbox__counter"><span id="imageModalCounter">1</span> / {$images|@count}</div>
				{/if}
			</div>
		</div>
	</div>
</div>
