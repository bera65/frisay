<div class="ms-catalog ms-catalog--plain">
	{if $listTitle}
	<header class="ms-listhead">
		<div class="ms-listhead__copy">
			<h1 class="ms-listhead__title">{$listTitle|escape}</h1>
		</div>
	</header>
	{/if}

	{include file='./plugin/catalogToolbar.tpl'}

	{if !$products|@count}
	<div class="ms-empty">
		<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
		<p>{$emptyMessage|default:'Ürün bulunamadı.'|escape}</p>
		<a href="{$domain}" class="ms-btn ms-btn--primary">{'Home Page'|translate}</a>
	</div>
	{else}
	{include file='./productGrid.tpl' products=$products}
	{include file='./plugin/pagination.tpl'}
	{/if}
</div>
