<div class="qty-picker ms-qty" id="qtyPicker">
	<button type="button" class="qty-btn" onclick="updateQty(-1)" aria-label="-">−</button>
	<input type="text" value="1" id="qty-input" data-product="{$product.id_product}" class="qty-input" readonly data-max="{$stock}" aria-label="Adet">
	<button type="button" class="qty-btn" onclick="updateQty(1)" aria-label="+">+</button>
</div>
