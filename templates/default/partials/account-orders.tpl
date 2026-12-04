{if !$selectedOrder}
<div class="bo" id="boOrders" data-initial="{$orderFilter|escape}">
	<aside class="bo-side">
		<h2>{'My Orders'|translate}</h2>
		<label class="bo-search">
			<input type="search" data-bo-search placeholder="{'Search order placeholder'|translate}" autocomplete="off">
		</label>
		<div class="bo-block">
			<h3>{'Status'|translate}</h3>
			<button type="button" class="bo-status-btn{if $orderFilter == 'all'} is-active{/if}" data-bo-status="all"><i></i>{'All'|translate} <b>{$orderBoard.all|default:0}</b></button>
			<button type="button" class="bo-status-btn{if $orderFilter == 'shipped'} is-active{/if}" data-bo-status="shipped"><i class="is-green"></i>{'In cargo'|translate} <b>{$orderBoard.shipped|default:0}</b></button>
			<button type="button" class="bo-status-btn{if $orderFilter == 'delivered'} is-active{/if}" data-bo-status="delivered"><i class="is-green"></i>{'Completed'|translate} <b>{$orderBoard.delivered|default:0}</b></button>
			<button type="button" class="bo-status-btn{if $orderFilter == 'cancelled' || $orderFilter == 'returns'} is-active{/if}" data-bo-status="cancelled"><i class="is-red"></i>{'Cancellations'|translate} <b>{$orderBoard.cancelled|default:0}</b></button>
		</div>
		{if $orderCargo|default:[]}
		<div class="bo-block">
			<div class="bo-block__head"><h3>{'Cargo'|translate}</h3></div>
			{foreach from=$orderCargo key=cargoName item=cargoCount name=cargo}
			<label class="bo-check{if $smarty.foreach.cargo.iteration > 4} is-extra{/if}">
				<input type="checkbox" data-bo-cargo value="{$cargoName|escape}">
				<span>{$cargoName|escape}</span>
				<b>{$cargoCount}</b>
			</label>
			{/foreach}
			{if $orderCargo|@count > 4}
			<button type="button" class="bo-more" data-bo-more>{'Show all cargo'|translate}</button>
			{/if}
		</div>
		{/if}
	</aside>
	<section class="bo-main">
		{if $allOrdersCount|default:0 == 0}
		<div class="dress-account-empty">
			<p>{'No orders yet'|translate}</p>
			<a href="{$domain}" class="prime-btn prime-btn--primary prime-btn--sm">{'Start shopping'|translate}</a>
		</div>
		{else}
		{include file='./account-order-rows.tpl'}
		<p class="bo-none" data-bo-empty hidden>{'No orders yet'|translate}</p>
		{/if}
	</section>
</div>
<script>
(function () {
	var root = document.getElementById('boOrders');
	if (!root) return;
	var list = root.querySelector('[data-bo-list]');
	var cards = list ? Array.prototype.slice.call(list.querySelectorAll('[data-bo-card]')) : [];
	var search = root.querySelector('[data-bo-search]');
	var empty = root.querySelector('[data-bo-empty]');
	var status = root.getAttribute('data-initial') || 'all';
	if (status === 'returns') status = 'cancelled';
	var newestFirst = true;
	function apply() {
		var q = search ? search.value.toLowerCase().trim() : '';
		var cargos = [];
		root.querySelectorAll('[data-bo-cargo]:checked').forEach(function (el) { cargos.push(el.value); });
		var visible = 0;
		cards.forEach(function (card) {
			var group = card.getAttribute('data-group') || '';
			var okStatus = status === 'all' || status === 'ongoing' && group !== 'cancelled' && group !== 'delivered' || group === status;
			var cargo = card.getAttribute('data-cargo') || '';
			var hay = (card.getAttribute('data-search') || '').toLowerCase();
			var show = okStatus && (!cargos.length || cargos.indexOf(cargo) !== -1) && (!q || hay.indexOf(q) !== -1);
			card.hidden = !show;
			if (show) visible++;
		});
		if (empty) empty.hidden = visible !== 0 || cards.length === 0;
	}
	root.querySelectorAll('[data-bo-status]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			status = btn.getAttribute('data-bo-status') || 'all';
			root.querySelectorAll('[data-bo-status]').forEach(function (item) {
				item.classList.toggle('is-active', item === btn);
			});
			apply();
		});
	});
	root.querySelectorAll('[data-bo-cargo]').forEach(function (box) {
		box.addEventListener('change', apply);
	});
	if (search) search.addEventListener('input', apply);
	var sortBtn = root.querySelector('[data-bo-sort]');
	if (sortBtn && list) {
		sortBtn.addEventListener('click', function () {
			newestFirst = !newestFirst;
			cards.sort(function (a, b) {
				var diff = (parseInt(a.getAttribute('data-date'), 10) || 0) - (parseInt(b.getAttribute('data-date'), 10) || 0);
				return newestFirst ? -diff : diff;
			});
			cards.forEach(function (card) { list.appendChild(card); });
			sortBtn.classList.toggle('is-flipped', !newestFirst);
		});
	}
	var more = root.querySelector('[data-bo-more]');
	if (more) {
		more.addEventListener('click', function () {
			root.querySelectorAll('.bo-check.is-extra').forEach(function (row) { row.classList.add('is-shown'); });
			more.hidden = true;
		});
	}
	apply();
})();
</script>

{else}
<div class="mb-3">
	<a href="{$domain}my-account?tab=orders{if $orderFilter != 'all'}&amp;filter={$orderFilter|escape}{/if}" class="sn-acc-back">{'Back to orders'|translate}</a>
</div>

<div class="account-order-detail sn-order-detail">
	<div class="account-order-card mb-4">
		<div class="account-order-card__meta">
			<div class="row g-2 small">
				<div class="col-md-3"><span class="text-muted">{'Order'|translate}</span><br><strong>#{$selectedOrder.reference|escape}</strong></div>
				<div class="col-md-3"><span class="text-muted">{'Order Date'|translate}</span><br><strong>{$selectedOrder.date_formatted}</strong></div>
				<div class="col-md-3"><span class="text-muted">{'Status'|translate}</span><br><strong>{$selectedOrder.status_label|escape}</strong></div>
				<div class="col-md-3"><span class="text-muted">{'Total'|translate}</span><br><strong class="account-order-card__total">{$selectedOrder.total_formatted}</strong></div>
			</div>
		</div>
	</div>

	{include file='./account-order-tracking.tpl'}

	<div class="dress-account-card mb-4">
		<h3 class="fs-6 mb-3">{'Products'|translate}</h3>
		{foreach $selectedOrder.items as $item}
		<div class="py-3 border-bottom">
			<div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
				<div>
					<div class="fw-semibold">{$item.product_name|escape}</div>
					<div class="small text-muted">{if $item.measure_label|default:''}{$item.measure_label|escape}{elseif $item.qty_label|default:''}{$item.qty_label|escape}{else}{$item.qty}{/if} x {$item.price_formatted}</div>
				</div>
				<div class="d-flex align-items-center gap-2">
					<strong>{$item.total_formatted}</strong>
					{if $selectedOrder.is_delivered && $item.id_product > 0}
					<a href="{$domain}product?id={$item.id_product}#product-reviews" class="btn btn-sm account-review-btn">{'Write a review'|translate}</a>
					{/if}
				</div>
			</div>
			{include file='./virtual-order-item.tpl' item=$item}
		</div>
		{/foreach}
	</div>

	<div class="dress-account-card mb-4">
		<h3 class="fs-6 mb-3">{'Order Summary'|translate}</h3>
		<div class="vstack gap-2 small">
			<div class="d-flex justify-content-between"><span>{'Subtotal'|translate}</span><span>{$selectedOrder.subtotal_formatted}</span></div>
			{if $selectedOrder.promotion_discount > 0}
			<div class="d-flex justify-content-between text-success">
				<span>{if $selectedOrder.promotion_name}{$selectedOrder.promotion_name|escape}{else}{'Discount'|translate}{/if}</span>
				<span>-{$selectedOrder.promotion_discount_formatted}</span>
			</div>
			{/if}
			{if $selectedOrder.coupon_discount > 0}
			<div class="d-flex justify-content-between text-success">
				<span>{'Coupon'|translate}{if $selectedOrder.coupon_code}: {$selectedOrder.coupon_code|escape}{/if}</span>
				<span>-{$selectedOrder.coupon_discount_formatted}</span>
			</div>
			{/if}
			{if $selectedOrder.payment_discount > 0}
			<div class="d-flex justify-content-between text-success">
				<span>{if $selectedOrder.payment_discount_label}{$selectedOrder.payment_discount_label|escape}{else}{'Discount'|translate}{/if}</span>
				<span>-{$selectedOrder.payment_discount_formatted}</span>
			</div>
			{/if}
			{if $selectedOrder.manual_discount|default:0 > 0}
			<div class="d-flex justify-content-between text-success">
				<span>{'Discount'|translate}</span>
				<span>-{$selectedOrder.manual_discount_formatted}</span>
			</div>
			{/if}
			<div class="d-flex justify-content-between"><span>{'Cargo'|translate}</span><span>{$selectedOrder.shipping_formatted}</span></div>
			<div class="d-flex justify-content-between"><span>{'Payment'|translate}</span><span>{$selectedOrder.payment_label|escape}</span></div>
			<div class="d-flex justify-content-between fw-bold border-top pt-2 mt-1"><span>{'Total'|translate}</span><span>{$selectedOrder.total_formatted}</span></div>
		</div>
	</div>

	{if $hooks.order_confirmation}
	<div class="dress-account-card mb-4">
		{$hooks.order_confirmation nofilter}
	</div>
	{/if}

	{if $hooks.order_detail}
	<div class="dress-account-card mb-4 account-order-hook">
		{$hooks.order_detail nofilter}
	</div>
	{/if}

	<div class="dress-account-card mb-4">
		<h3 class="fs-6 mb-3">{'Delivery Address'|translate}</h3>
		<p class="mb-1 fw-semibold">{$selectedOrder.customer_name|escape}</p>
		<p class="mb-0 text-muted">{$selectedOrder.address_district|escape} / {$selectedOrder.address_city|escape}<br>{$selectedOrder.address_text|escape}</p>
	</div>

	<div class="account-order-actions d-flex flex-wrap gap-2">
		<a href="{$domain}my-account?order={$selectedOrder.id_order}&amp;download_contract=1" target="_blank" rel="noopener" class="prime-btn prime-btn--outline prime-btn--sm">{'Download distance sales contract'|translate}</a>
		{if $selectedOrder.can_cancel}
		<a href="{$domain}cancel-request?id_order={$selectedOrder.id_order}" class="prime-btn prime-btn--danger prime-btn--sm">{'Request cancellation'|translate}</a>
		{elseif $selectedOrder.cancel_request}
		<span class="badge bg-secondary">{'Cancel request'|translate}: {$selectedOrder.cancel_request.status_label|escape}</span>
		{/if}

		{if $selectedOrder.can_return}
		<a href="{$domain}return-request?id_order={$selectedOrder.id_order}" class="prime-btn prime-btn--outline prime-btn--sm">{'Request return'|translate}</a>
		{elseif $selectedOrder.return_request}
		<a href="{$domain}returns?id={$selectedOrder.return_request.id_return}" class="prime-btn prime-btn--outline prime-btn--sm">{'View return request'|translate}</a>
		{/if}

		{if $selectedOrder.cancel_request && $selectedOrder.cancel_request.admin_receipt_url}
		<a href="{$selectedOrder.cancel_request.admin_receipt_url|escape}" target="_blank" class="prime-btn prime-btn--outline prime-btn--sm">{'Cancel receipt'|translate}</a>
		{/if}

		{if $selectedOrder.has_invoice|default:false && $selectedOrder.invoice_view_url|default:''}
		<a href="{$selectedOrder.invoice_view_url|escape}" target="_blank" rel="noopener" class="prime-btn prime-btn--outline prime-btn--sm">{$selectedOrder.invoice_label|default:'Invoice'|translate|escape}</a>
		{/if}
	</div>

	{if $selectedOrder.cancel_request && $selectedOrder.cancel_request.admin_message}
	<div class="alert alert-info mt-3 mb-0 small">
		<strong>{'Store response'|translate}:</strong> {$selectedOrder.cancel_request.admin_message|escape|nl2br}
	</div>
	{/if}

	{include file='./order-contact.tpl'}
</div>
{/if}
