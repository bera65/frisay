{assign var=blFallback value=[]}
{foreach $categoryBlocks|default:[] as $block name=blFb}
	{assign var=blFbImg value=$block.category.image_url|default:''}
	{if $blFbImg == '' && $block.products|@count > 0}{assign var=blFbImg value=$block.products[0].image_url}{/if}
	{append var=blFallback value=['image' => $blFbImg, 'url' => $block.url, 'label' => $block.category.category_name, 'title' => $block.category.category_name]}
{/foreach}
{if $blFallback|@count == 0}
	{foreach $featuredProducts|default:[] as $fp name=blFb}
		{if $smarty.foreach.blFb.iteration > 3}{break}{/if}
		{append var=blFallback value=['image' => $fp.image_url, 'url' => $fp.url, 'label' => $fp.category_name|default:'', 'title' => $fp.product_name]}
	{/foreach}
{/if}

{assign var=blCards value=[]}
{for $blI=1 to 3}
	{assign var=blImgKey value="feature`$blI`_image"}
	{assign var=blTitleKey value="feature`$blI`_title"}
	{assign var=blLinkKey value="feature`$blI`_link"}
	{assign var=blIdx value=$blI - 1}
	{assign var=blFb value=$blFallback[$blIdx]|default:[]}
	{assign var=blImg value=$themeOptions[$blImgKey]|default:''}
	{if $blImg == ''}{assign var=blImg value=$blFb.image|default:''}{/if}
	{assign var=blUrl value=$themeOptions[$blLinkKey]|default:''}
	{if $blUrl == ''}{assign var=blUrl value=$blFb.url|default:''}{/if}
	{assign var=blTitle value=$themeOptions[$blTitleKey]|default:''}
	{if $blTitle == ''}{assign var=blTitle value=$blFb.title|default:''}{/if}
	{if $blImg != '' && $blUrl != ''}
		{append var=blCards value=['image' => $blImg, 'url' => $blUrl, 'label' => $blFb.label|default:'', 'title' => $blTitle]}
	{/if}
{/for}

{foreach $blFallback as $blFb name=blExtra}
	{if $smarty.foreach.blExtra.iteration > 3 && $blFb.image != '' && $blFb.url != ''}
		{append var=blCards value=$blFb}
	{/if}
{/foreach}

{if $themeOptions.show_featured|default:'1' == '1' && $blCards|@count > 0}
<section class="ms-section nx-season" aria-labelledby="msTitleFeatured">
	<h2 class="nx-season__title" id="msTitleFeatured">{$themeOptions.title_featured|default:'Yeni Sezon'|escape}</h2>
	<div class="ms-rail nx-season__rail" data-ms-rail>
		<button type="button" class="ms-rail__btn ms-rail__btn--prev" data-ms-rail-prev aria-label="Önceki" aria-controls="nxSeasonTrack">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
		</button>
		<div class="ms-rail__track" id="nxSeasonTrack">
			{foreach $blCards as $card}
			<a href="{$card.url|escape}" class="ms-rail__item nx-season__card">
				<span class="nx-season__media"><img src="{$card.image|escape}" alt="" width="132" height="132" loading="lazy" decoding="async"></span>
				<span>{$card.title|default:$card.label|default:('Shop Now'|translate)|escape}</span>
			</a>
			{/foreach}
		</div>
		<button type="button" class="ms-rail__btn ms-rail__btn--next" data-ms-rail-next aria-label="Sonraki" aria-controls="nxSeasonTrack">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
		</button>
	</div>
</section>
{/if}
