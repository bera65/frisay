<div class="bo-list" data-bo-list>
	{assign var=boOrders value=$allAccountOrders|default:$orders}
	{foreach $boOrders as $o}
	<article class="bo-card bo-card--{$o.board_group|default:'other'|escape}" data-bo-card data-group="{$o.board_group|default:'other'|escape}" data-cargo="{$o.cargo_name|default:''|escape}" data-date="{$o.board_ts|default:0}" data-step="{$o.board_step|default:1}" data-search="{$o.reference|escape}">
		<div class="bo-card__top">
			<div class="bo-card__lead">
				<span class="bo-status bo-status--{$o.board_group|default:'other'|escape}">{$o.status_label|escape}</span>
				<strong class="bo-ref">{$o.reference|escape}</strong>
				<span class="bo-cargo-note">{if $o.cargo_name}{$o.cargo_name|escape}{else}{'Cargo'|translate}{/if} · {$o.shipping_formatted}</span>
			</div>
			<div class="bo-card__when">
				<span>{$o.date_full|escape}</span>
				<span class="bo-delivery">{$o.status_label|escape}</span>
			</div>
		</div>
		<div class="bo-progress" aria-hidden="true"><span class="bo-progress__fill"></span></div>
		<div class="bo-card__body">
			<a class="bo-thumb" href="{$domain}my-account?order={$o.id_order}">
				<img src="{$o.thumb_url|escape}" alt="{$o.thumb_product|escape}">
				{if $o.qty_label|default:'0' != '0'}<span>{$o.qty_label|escape}</span>{/if}
			</a>
			<div class="bo-card__info">
				<span class="bo-product">{$o.thumb_product|escape}</span>
				<span class="bo-items">{$o.item_count|default:0} {'Order product unit'|translate} · {$o.qty_label|default:'0'|escape} {'Pieces'|translate}</span>
			</div>
			<div class="bo-card__foot">
				<div class="bo-card__pay">
					<span class="bo-total-label">{'Total'|translate}</span>
					<strong>{$o.total_formatted}</strong>
				</div>
				<div class="bo-card__actions">
					<a class="prime-btn prime-btn--primary prime-btn--sm" href="{$domain}my-account?order={$o.id_order}">{'Order Detail'|translate}</a>
				</div>
			</div>
		</div>
	</article>
	{/foreach}
</div>
