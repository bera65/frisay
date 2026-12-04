<div class="pe-tab-pane" id="pePaneFeatures" role="tabpanel" data-tab="features">
	<div class="pe-card" id="pfEditor">
		<div class="pe-card-head">
			<div>
				<h2>{'Features'|adminT}</h2>
				<p>{'Select a title. New titles are added from the Features menu.'|adminT}</p>
			</div>
		</div>
		<input type="hidden" name="pf_form" value="1">

		{if $featureLangs|@count > 1}
		<div class="pf-langs" role="tablist">
			{foreach $featureLangs as $lang}
			<button type="button" class="btn btn-sm pf-lang-btn{if $lang@first} btn-dark{else} btn-outline-secondary{/if}" data-pf-lang="{$lang.code|escape}">{$lang.label|escape}</button>
			{/foreach}
		</div>
		{/if}

		<div id="pfRows">
			{foreach $featureRows as $row}
			<div class="pf-row">
				<input type="hidden" name="pf_id[{$row@index}]" value="{$row.id}">
				<select class="form-select pf-group" name="pf_group[{$row@index}]">
					<option value="">{'Select'|adminT}</option>
					{foreach $featureGroups as $group}
					<option value="{$group.id}"{if $row.id_group == $group.id} selected{/if}>{$group.name|escape}</option>
					{/foreach}
				</select>
				{foreach $featureLangs as $lang}
				<div class="pf-lang" data-lang="{$lang.code|escape}"{if !$lang@first} hidden{/if}>
					<input class="form-control" name="pf_value[{$row@index}][{$lang.code|escape}]" value="{$row.langs[$lang.code].value|default:''|escape}" placeholder="8 GB" aria-label="{'Value'|adminT}">
				</div>
				{/foreach}
				<button type="button" class="btn btn-sm btn-outline-danger pf-remove">{'Delete'|adminT}</button>
			</div>
			{/foreach}
		</div>

		{if $featureGroups|@count}
		<button type="button" class="btn btn-sm btn-outline-dark pf-add" id="pfAdd">+ {'Add'|adminT}</button>
		{else}
		<p class="text-muted mb-0">{'Add a feature title from the Features menu first.'|adminT}{if $featureAdminUrl} <a href="{$featureAdminUrl|escape}">{'Features'|adminT}</a>{/if}</p>
		{/if}
	</div>
</div>

<template id="pfRowTemplate">
	<div class="pf-row">
		<input type="hidden" name="pf_id[__I__]" value="0">
		<select class="form-select pf-group" name="pf_group[__I__]">
			<option value="">{'Select'|adminT}</option>
			{foreach $featureGroups as $group}
			<option value="{$group.id}">{$group.name|escape}</option>
			{/foreach}
		</select>
		{foreach $featureLangs as $lang}
		<div class="pf-lang" data-lang="{$lang.code|escape}"{if !$lang@first} hidden{/if}>
			<input class="form-control" name="pf_value[__I__][{$lang.code|escape}]" value="" placeholder="8 GB" aria-label="{'Value'|adminT}">
		</div>
		{/foreach}
		<button type="button" class="btn btn-sm btn-outline-danger pf-remove">{'Delete'|adminT}</button>
	</div>
</template>

<style>
	.pf-langs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
	.pf-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 8px; }
	.pf-group { flex: 0 1 240px; min-width: 180px; }
	.pf-lang { display: flex; gap: 8px; flex: 1 1 180px; }
	.pf-lang[hidden] { display: none !important; }
	.pf-lang .form-control { flex: 1; }
	.pf-add { margin-top: 4px; }
</style>

<script>
(function () {
	var root = document.getElementById('pfEditor');
	var list = document.getElementById('pfRows');
	var tpl = document.getElementById('pfRowTemplate');
	if (!root || !list || !tpl || root.getAttribute('data-ready') === '1') {
		return;
	}
	root.setAttribute('data-ready', '1');
	var next = list.querySelectorAll('.pf-row').length;
	var current = '';
	var firstBtn = root.querySelector('.pf-lang-btn');
	if (firstBtn) {
		current = firstBtn.getAttribute('data-pf-lang') || '';
	}

	function showLang(code) {
		current = code;
		root.querySelectorAll('.pf-lang-btn').forEach(function (btn) {
			var on = btn.getAttribute('data-pf-lang') === code;
			btn.classList.toggle('btn-dark', on);
			btn.classList.toggle('btn-outline-secondary', !on);
		});
		root.querySelectorAll('.pf-lang').forEach(function (el) {
			el.hidden = el.getAttribute('data-lang') !== code;
		});
	}

	root.addEventListener('click', function (event) {
		var langBtn = event.target.closest('.pf-lang-btn');
		if (langBtn) {
			showLang(langBtn.getAttribute('data-pf-lang') || '');
			return;
		}
		if (event.target.id === 'pfAdd' || event.target.closest('#pfAdd')) {
			if (next >= 40) {
				return;
			}
			var wrap = document.createElement('div');
			wrap.innerHTML = tpl.innerHTML.replace(/__I__/g, String(next));
			var row = wrap.firstElementChild;
			if (row) {
				list.appendChild(row);
				next += 1;
				if (current) {
					showLang(current);
				}
			}
			return;
		}
		var remove = event.target.closest('.pf-remove');
		if (remove) {
			var row = remove.closest('.pf-row');
			if (row) {
				row.remove();
			}
		}
	});
})();
</script>
