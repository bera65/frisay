{if $themeOptions.show_categories|default:'1' == '1' && ($homeCategories|default:[]|@count > 0 || $menuCategories|default:[]|@count > 0)}
<section class="ms-section nx-trending" aria-labelledby="msTitleCategories" data-nx-trending>
	<div class="nx-trending__heading">
		<h2 id="msTitleCategories">{$themeOptions.title_categories|default:'Trending deals'|escape}</h2>
		<a class="nx-trending__more" href="{$domain}special">{'See More'|translate}<span aria-hidden="true">→</span></a>
	</div>
	<div class="nx-trending__toolbar">
		<div class="nx-trending__tabs" role="tablist" aria-label="{'Categories'|translate}">
			<button type="button" class="nx-trending__tab is-active" role="tab" aria-selected="true" data-nx-category="all">{'All'|translate}</button>
			{foreach $categoryBlocks|default:[] as $block name=nxCategory}
			{if $smarty.foreach.nxCategory.iteration > 7}{break}{/if}
			<button type="button" class="nx-trending__tab" role="tab" aria-selected="false" data-nx-category="{$block.category.id_category|escape}">{$block.category.category_name|escape}</button>
			{/foreach}
		</div>
	</div>
	<div class="nx-trending__panels">
		<div class="nx-trending__panel is-active" role="tabpanel" data-nx-panel="all">
			{include file='../productList.tpl' products=$featuredProducts|default:[] id='nxTrendingAll'}
		</div>
		{foreach $categoryBlocks|default:[] as $block name=nxPanel}
		{if $smarty.foreach.nxPanel.iteration > 7}{break}{/if}
		<div class="nx-trending__panel" role="tabpanel" data-nx-panel="{$block.category.id_category|escape}" hidden>
			{include file='../productList.tpl' products=$block.products id="`nxTrending``$block.category.id_category`"}
		</div>
		{/foreach}
	</div>
</section>
{/if}
