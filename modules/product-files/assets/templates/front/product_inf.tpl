{if $logo_url}
<div class="product-info-logo"><img src="{$logo_url|escape}" alt="{$logo_name|escape}" loading="lazy" style="max-width:120px;height:auto"></div>
{/if}
{if $links|@count}
<div class="product-files-links d-flex flex-wrap gap-2 mt-2 mb-2">
	{foreach $links as $link}
	<a href="{$link.url|escape}" class="btn btn-outline-primary btn-sm"{if $link.open_new_tab} target="_blank" rel="noopener noreferrer"{/if}>{$link.title|escape}</a>
	{/foreach}
</div>
{/if}
