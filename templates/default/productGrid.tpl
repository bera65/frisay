{assign var="listProducts" value=$products|default:[]}
{if $listProducts|@count == 0 && isset($product)}
	{assign var="listProducts" value=$product}
{/if}
{if $listProducts|@count > 0}
<div class="ms-grid{if $msGridCompact|default:false} ms-grid--compact{/if}">
	{foreach $listProducts as $p}
	{include file='./partials/ms-product-card.tpl' p=$p msEager=$p@first}
	{/foreach}
</div>
{/if}
