<style>
	.order-calc-arc {
		isolation: isolate;
		position: relative;
		width: min(100%, 340px);
		aspect-ratio: 2 / 1;
		overflow: hidden;
		margin-inline: auto;
	}
	.order-calc-arc::before {
		content: "";
		position: absolute;
		inset: 0 0 auto;
		z-index: -1;
		aspect-ratio: 1;
		background: conic-gradient(from 270deg, var(--order-calc-segments));
		mask-image: radial-gradient(circle closest-side, transparent 80%, black 81% 99%, transparent 100%);
	}
	.order-calc-arc-value {
		position: absolute;
		inset: auto 0 0;
		text-align: center;
	}
	.order-calc-dot {
		display: inline-block;
		width: .75rem;
		height: .75rem;
		border-radius: 50%;
		flex: 0 0 auto;
	}
</style>
<div class="marketplace-admin">
	<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
		<h1 class="h4 mb-0">Pazaryeri kârlılık hesaplayıcısı</h1>
		<a class="btn btn-outline-secondary" href="{$ordersUrl|escape}">Siparişlere dön</a>
	</div>

	<div class="row g-3">
		<div class="col-lg-4">
			<form class="admin-panel p-3" method="post" action="{$calcUrl|escape}">
				<input type="hidden" name="token" value="{$calcToken|escape}">
				{if $calcError}<div class="alert alert-danger" role="alert">{$calcError|escape}</div>{/if}
				{if !$calcPlatforms}<p class="alert alert-info">Hesaplama için bir pazaryeri modülünü etkinleştirin.</p>{/if}
				<label class="form-label" for="calcPlatform">Pazaryeri</label>
				<select class="form-select mb-3" id="calcPlatform" name="platform" required>
					<option value="">Pazaryeri seçin</option>
					{foreach $calcPlatforms as $key => $rates}
					<option value="{$key|escape}" data-commission="{$rates.commission|escape}" data-shipping="{if $rates.shipping !== null}{$rates.shipping|number_format:2:'.':''}{/if}" data-fee="{$rates.fee|escape}" data-fee-unit="{if $rates.feeType == 'percent'}%{else}TL{/if}" data-withholding="{$rates.withholding|escape}"{if $calcPlatform == $key} selected{/if}>{$rates.label|escape}</option>
					{/foreach}
				</select>

				<div class="rounded bg-light p-2 mb-3 small" id="calcPlatformRates" aria-live="polite" {if !$calcPlatform}hidden{/if}>
					<div>İşlem ücreti <strong id="calcFee"></strong></div>
					<div>Stopaj <strong id="calcWithholding"></strong></div>
				</div>

				{foreach $calcFields as $key => $field}
				<div class="mb-3">
					<label class="form-label" for="calc-{$key|escape}">{$field.label|escape}</label>
					<div class="input-group">
						<input class="form-control" type="text" inputmode="decimal" name="{$key|escape}" id="calc-{$key|escape}" value="{$field.value|escape}" required>
						<span class="input-group-text">{$field.unit|escape}</span>
					</div>
				</div>
				{/foreach}
				<button class="btn btn-dark w-100" type="submit"{if !$calcPlatforms} disabled{/if}>Hesapla</button>
			</form>
		</div>

		{if $calcResult}
		<div class="col-lg-8">
			<div class="row g-3 mb-3">
				<div class="col-sm-6">
					<div class="admin-panel p-3 h-100">
						<div class="text-muted">Net kâr</div>
						<strong class="fs-3 {if $calcResult.net < 0}text-danger{else}text-success{/if}">{$calcResult.net|number_format:2:',':'.'} TL</strong>
					</div>
				</div>
				<div class="col-sm-6">
					<div class="admin-panel p-3 h-100">
						<div class="text-muted">Kâr marjı</div>
						<strong class="fs-3 {if $calcResult.margin < 0}text-danger{else}text-success{/if}">%{$calcResult.margin|number_format:2:',':'.'}</strong>
					</div>
				</div>
			</div>

			<section class="admin-panel p-3 mb-3">
				<h2 class="h6 mb-3">Satış tutarının dağılımı</h2>
				<div class="order-calc-arc mb-3" style="--order-calc-segments: {$calcSegments|escape}">
					<div class="order-calc-arc-value">
						<strong class="fs-3">{$calcResult.sale|number_format:2:',':'.'} TL</strong>
						<div class="small text-muted">Satış fiyatı</div>
					</div>
				</div>
				{if $calcResult.net < 0}
				<p class="small text-danger mb-2">Giderler satış tutarını aşıyor. Halka giderlerin dağılımını, tablodaki yüzdeler satış tutarına oranı gösterir.</p>
				{/if}
				<table class="table align-middle mb-0">
					<thead class="small text-muted">
						<tr><th scope="col">Kalem</th><th scope="col" class="text-end">Tutar</th><th scope="col" class="text-end">Satışa oranı</th></tr>
					</thead>
					<tbody>
						{foreach $calcDistribution as $item}
						<tr>
							<th scope="row" class="fw-normal">
								<span class="d-flex align-items-center gap-2">
									<span class="order-calc-dot" style="background-color: {$item.color|escape}" aria-hidden="true"></span>
									{$item.label|escape}
								</span>
							</th>
							<td class="text-end text-nowrap fw-semibold{if $item.value < 0} text-danger{/if}">{$item.value|number_format:2:',':'.'} TL</td>
							<td class="text-end text-nowrap text-muted">%{$item.share|number_format:1:',':'.'}</td>
						</tr>
						{/foreach}
					</tbody>
				</table>
				<div class="d-flex flex-wrap justify-content-between gap-2 mt-3 small text-muted">
					<span>Pazaryeri kesintileri sonrası <strong>{$calcResult.payout|number_format:2:',':'.'} TL</strong></span>
					<span>KDV öncesi kâr <strong>{$calcResult.gross|number_format:2:',':'.'} TL</strong></span>
				</div>
			</section>

			{foreach $calcCharts as $title => $bars}
			<section class="admin-panel p-3 mb-3">
				<h2 class="h6 mb-3">{$title|escape}</h2>
				{foreach $bars as $bar}
				<div class="mb-2">
					<div class="d-flex justify-content-between gap-2 small">
						<span>{$bar.label|escape}</span>
						<strong class="text-nowrap">{$bar.value|number_format:2:',':'.'} TL</strong>
					</div>
					<div class="progress mt-1" style="height: 6px" aria-hidden="true">
						<div class="progress-bar bg-{$bar.tone|escape}" style="width: {$bar.width|escape}%"></div>
					</div>
				</div>
				{/foreach}
				{if $title == 'KDV hesabı'}
				<p class="small text-muted mb-0 mt-3">Girilen KDV oranı KDV öncesi kâra uygulanır. Komisyon ve kargo için %20 kullanılır. Ödenecek KDV sıfırın altına düşerse fark ayrı gösterilir.</p>
				{/if}
			</section>
			{/foreach}
		</div>
		{/if}
	</div>
</div>

<script>
(function () {
	var platform = document.getElementById('calcPlatform');
	var platformRates = document.getElementById('calcPlatformRates');
	var fee = document.getElementById('calcFee');
	var withholding = document.getElementById('calcWithholding');
	var formatter = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 4 });

	function updateRates() {
		var selected = platform.options[platform.selectedIndex];
		platformRates.hidden = !selected.value;
		if (selected.value) {
			fee.textContent = formatter.format(selected.dataset.fee) + ' ' + selected.dataset.feeUnit;
			withholding.textContent = '%' + formatter.format(selected.dataset.withholding);
		}
	}

	platform.addEventListener('change', function () {
		var selected = platform.options[platform.selectedIndex];
		document.getElementById('calc-commission').value = selected.dataset.commission || '';
		document.getElementById('calc-shipping').value = selected.dataset.shipping || '';
		updateRates();
	});
	updateRates();
})();
</script>
