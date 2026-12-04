{foreach $featureGroups as $group}
<div class="prime-filter__group">
	<h3 class="prime-filter__label">{$group.name|escape}</h3>
	<ul class="prime-filter-list{if $group.values|@count > 6} prime-filter-list--scroll{/if}">
		<li>
			<label class="prime-filter-check">
				<input type="radio" name="feat[{$group.name|escape}]" value=""{if $group.selected == ''} checked{/if} onchange="this.form.submit()">
				<span>Tümü</span>
			</label>
		</li>
		{foreach $group.values as $item}
		<li>
			<label class="prime-filter-check">
				<input type="radio" name="feat[{$group.name|escape}]" value="{$item.value|escape}"{if $group.selected == $item.value} checked{/if} onchange="this.form.submit()">
				<span>{$item.value|escape} <small class="text-muted">({$item.count})</small></span>
			</label>
		</li>
		{/foreach}
	</ul>
</div>
{/foreach}
