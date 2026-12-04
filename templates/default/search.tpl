{if $searchQuery != ''}
	{if !$listTitle}{assign var=listTitle value='Ürün Ara'}{/if}
	{include file='./catalog.tpl'}
{else}
<div class="ms-catalog ms-catalog--plain">
	<header class="ms-listhead">
		<div class="ms-listhead__copy">
			<h1 class="ms-listhead__title">Ürün Ara</h1>
		</div>
	</header>
	<div class="ms-empty">
		<p>Sonuç bulunamadı</p>
		<a href="{$domain}" class="ms-btn ms-btn--primary">{'Home Page'|translate}</a>
	</div>
</div>
{/if}
