<a href="{$msUrl|escape}" class="ms-cat">
	<span class="ms-cat__media">
		{if $msImg|default:'' != ''}
		<img src="{$msImg|escape}" alt="" width="72" height="72" loading="lazy" decoding="async">
		{else}
		<span class="ms-cat__initial" aria-hidden="true">{$msInitial|default:'•'|escape}</span>
		{/if}
	</span>
	<span class="ms-cat__body">
		<strong class="ms-cat__name">{$msName|escape}</strong>
		<span class="ms-cat__link">{'Shop Now'|translate}</span>
	</span>
</a>
