<section class="fshop-compare-page" aria-labelledby="fshopCompareTitle">
<div class="fshop-compare-page__heading">
	<h1 id="fshopCompareTitle">Ürün Karşılaştırma</h1>
	{if $compareProducts|@count > 0}
	<button type="button" class="fshop-compare-toggle" data-compare-clear-page="{$domain|escape}compare-products">Temizle</button>
	{/if}
</div>
{if $compareProducts|@count < 2}
<p>Karşılaştırmak için en az iki satışa açık ürün seçin.</p>
{else}
<div class="fshop-compare-result" tabindex="0" role="region" aria-label="Karşılaştırma tablosu">
<table class="fshop-compare-table">
	<thead><tr>
		<th scope="col">Ürün</th>
		{foreach $compareProducts as $item}
		<th scope="col">
			<a href="{$item.url|escape}">
				<img src="{$item.image_url|escape}" alt="" width="96" height="96">
				{$item.product_name|escape}
			</a>
		</th>
		{/foreach}
	</tr></thead>
	<tbody>
		{if !$compareHidePrices}<tr><th scope="row">Fiyat</th>{foreach $compareProducts as $item}<td>{$item.price_formatted|escape}</td>{/foreach}</tr>{/if}
		<tr><th scope="row">Marka</th>{foreach $compareProducts as $item}<td>{$item.brand_name|default:'—'|escape}</td>{/foreach}</tr>
		<tr><th scope="row">Kategori</th>{foreach $compareProducts as $item}<td>{$item.category_name|default:'—'|escape}</td>{/foreach}</tr>
		<tr><th scope="row">Stok durumu</th>{foreach $compareProducts as $item}<td>{if $item.in_stock}Stokta{else}Stokta yok{/if}</td>{/foreach}</tr>
		<tr><th scope="row">Açıklama</th>{foreach $compareProducts as $item}<td>{$item.compare_description|default:'—'|escape}</td>{/foreach}</tr>
		{if $compareFeatureRows}
		<tr class="fshop-compare-section"><th colspan="{($compareProducts|@count)+1}">Ürün Özellikleri</th></tr>
		{foreach $compareFeatureRows as $feature}
		<tr>
			<th scope="row">{$feature.name|escape}</th>
			{foreach $compareProducts as $item}
			<td>{if isset($feature.values[$item.id_product])}{foreach $feature.values[$item.id_product] as $value name=featureValues}{if !$smarty.foreach.featureValues.first}, {/if}{$value|escape}{/foreach}{else}—{/if}</td>
			{/foreach}
		</tr>
		{/foreach}
		{/if}
	</tbody>
</table>
</div>
{/if}
</section>
