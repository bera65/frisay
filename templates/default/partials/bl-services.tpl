<section class="bl-services" aria-label="Hizmetler">
	<div class="ms-container bl-services__grid">
		<div class="bl-service">
			<span class="bl-service__icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg></span>
			<span class="bl-service__text">
				{if $freeShippingMin > 0}
				<strong>{'Free Shipping'|translate}</strong>
				<span>{Tools::displayPrice($freeShippingMin)} {'Free shipping over'|translate}</span>
				{else}
				<strong>{'Delivery'|translate}</strong>
				<span>{'Order Traking'|translate}</span>
				{/if}
			</span>
		</div>
		<div class="bl-service">
			<span class="bl-service__icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg></span>
			<span class="bl-service__text">
				<strong>{'Easy Returns'|translate}</strong>
				<span>{'Secure payment'|translate}</span>
			</span>
		</div>
		<div class="bl-service">
			<span class="bl-service__icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 10h.01M12 10h.01M16 10h.01"/></svg></span>
			<span class="bl-service__text">
				<strong>{'Support'|translate}</strong>
				<span>{$openHour|escape} – {$closeHour|escape}</span>
			</span>
		</div>
	</div>
</section>
