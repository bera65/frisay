{assign var="listProducts" value=$products|default:[]}
{if $listProducts|@count == 0 && isset($product)}
	{assign var="listProducts" value=$product}
{/if}
{if $listProducts|@count > 0}
<div class="ms-rail" data-ms-rail>
	<button type="button" class="ms-rail__btn ms-rail__btn--prev" data-ms-rail-prev aria-label="Önceki">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
	</button>
	<div class="ms-rail__track" id="{$id|default:'msRail'|escape}">
		{foreach $listProducts as $p}
		<div class="ms-rail__item">
			{include file='./partials/ms-product-card.tpl' p=$p}
		</div>
		{/foreach}
	</div>
	<button type="button" class="ms-rail__btn ms-rail__btn--next" data-ms-rail-next aria-label="Sonraki">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
	</button>
</div>
{/if}
