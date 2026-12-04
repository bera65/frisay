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
