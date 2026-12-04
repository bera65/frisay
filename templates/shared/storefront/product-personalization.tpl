{if $inStock && $personalizationFields|default:[]}
<fieldset class="{$personalizationClass|default:'border rounded p-3 my-3'|escape}" id="productPersonalization" data-product="{$product.id_product}">
	{assign var=defaultPersonalizationTitle value='Personalize your product'|translate}
	<legend class="{if !$personalizationClass|default:''}float-none w-auto px-2 fs-6{/if}">{$personalizationTitle|default:$defaultPersonalizationTitle|escape}</legend>
	{foreach $personalizationFields as $field}
		{assign var=fieldId value="productPersonalizationField{$field.id}"}
		{assign var=fieldLabel value=$field.label|lower}
		{assign var=isGiftNote value=($giftNoteTemplate|default:'' && $field.type == 'text' && ($fieldLabel == 'not' || $fieldLabel == 'hediye notu' || $fieldLabel == 'kart mesajı' || $fieldLabel == 'kart notu' || $fieldLabel == 'gift note' || $fieldLabel == 'card message'))}
		<div class="{$personalizationFieldClass|default:'mb-3'|escape}"{if $isGiftNote} data-storefront-gift-note{/if}>
			<label for="{$fieldId}">{if $isGiftNote}{$giftNoteLabel|default:$field.label|escape}{else}{$field.label|escape}{/if}{if $field.required} <span aria-hidden="true">*</span>{/if}</label>
			{if $isGiftNote}
				{include file=$giftNoteTemplate field=$field fieldId=$fieldId}
			{elseif $field.type == 'text'}
				<textarea id="{$fieldId}" name="personalizations[{$field.id}]" class="form-control" rows="3" maxlength="500"{if $field.required} required{/if}></textarea>
			{elseif $field.type == 'date'}
				<input id="{$fieldId}" name="personalizations[{$field.id}]" class="form-control" type="date"{if $field.min_date|default:''} min="{$field.min_date|escape}"{/if}{if $field.required} required{/if}>
			{elseif $field.type == 'image'}
				<input id="{$fieldId}" name="personalization_files[{$field.id}]" class="form-control" type="file" accept="image/jpeg,image/png,image/webp"{if $field.required} required{/if}>
			{/if}
		</div>
	{/foreach}
</fieldset>
{/if}
