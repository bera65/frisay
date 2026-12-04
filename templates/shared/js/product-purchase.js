function updateQty(val) {
	const input = document.getElementById('qty-input');
	if (!input) return;

	const max = parseInt(input.dataset.max, 10) || 99;
	let current = parseInt(input.value, 10) || 1;
	const next = current + val;

	if (next >= 1 && next <= max) {
		input.value = next;
	}
}

(function () {
	var root = document.getElementById('productVariations');
	var dataEl = document.getElementById('variationItemsData');

	if (!root || !dataEl) {
		return;
	}

	var items = [];
	try {
		items = JSON.parse(dataEl.textContent || '[]');
	} catch (e) {
		items = [];
	}

	var groups = Array.prototype.slice.call(root.querySelectorAll('.product-variation-group'));
	var requiredGroups = groups.length;
	var selected = {};
	var hidden = document.getElementById('selectedVariationId');
	var priceEl = document.getElementById('productCurrentPrice');
	var oldPriceEl = document.getElementById('productOldPrice');
	var discountEl = document.getElementById('productDiscount');
	var qtyInput = document.getElementById('qty-input');
	var qtyPicker = document.getElementById('qtyPicker');
	var addBtns = Array.prototype.slice.call(document.querySelectorAll('.addtocart.requires-variation'));
	var hint = document.getElementById('variationHint');
	var summaryEl = document.getElementById('variationSummary');
	var basePriceHtml = priceEl ? priceEl.innerHTML : '';
	var baseOldPriceHtml = oldPriceEl ? oldPriceEl.innerHTML : '';
	var baseDiscountText = discountEl ? discountEl.textContent : '';
	var selectHint = root.getAttribute('data-select-hint') || 'LÃ¼tfen seÃ§enekleri belirleyin';
	var outHint = root.getAttribute('data-out-hint') || 'TÃ¼kendi';

	function t(key, fallback) {
		if (key === 'selectOptions') {
			return selectHint;
		}

		if (key === 'outOfStock') {
			return outHint;
		}

		return fallback || key;
	}

	function optionKeys(obj) {
		return Object.keys(obj || {});
	}

	function getGroupOrder() {
		return groups.map(function (groupEl) {
			var btn = groupEl.querySelector('.product-variation-option');

			return btn ? btn.getAttribute('data-group') : '';
		}).filter(Boolean);
	}

	function findMatch() {
		var selectedKeys = optionKeys(selected);

		if (selectedKeys.length < requiredGroups) {
			return null;
		}

		return items.find(function (item) {
			var opts = item.options || {};
			var keys = optionKeys(opts);

			if (keys.length !== selectedKeys.length) {
				return false;
			}

			for (var i = 0; i < keys.length; i++) {
				var key = keys[i];

				if (opts[key] !== selected[key]) {
					return false;
				}
			}

			return true;
		}) || null;
	}

	function isOptionAvailable(group, value) {
		var trial = Object.assign({}, selected);
		trial[group] = value;

		return items.some(function (item) {
			var opts = item.options || {};

			for (var key in trial) {
				if (trial[key] === '') {
					continue;
				}

				if (opts[key] !== trial[key]) {
					return false;
				}
			}

			return item.in_stock;
		});
	}

	function updateGroupLabel(group, value) {
		var label = root.querySelector('.product-variation-selected[data-group-label="' + group + '"]');

		if (label) {
			label.textContent = value ? ': ' + value : '';
		}
	}

	function clearInvalidSelections() {
		var order = getGroupOrder();
		var changed = false;

		order.forEach(function (group) {
			var value = selected[group];

			if (!value) {
				return;
			}

			if (!isOptionAvailable(group, value)) {
				delete selected[group];
				changed = true;
			}
		});

		return changed;
	}

	function refreshOptionStates() {
		root.querySelectorAll('.product-variation-option').forEach(function (btn) {
			var group = btn.getAttribute('data-group');
			var value = btn.getAttribute('data-value');
			var available = isOptionAvailable(group, value);
			var isSelected = selected[group] === value;

			btn.disabled = !available;
			btn.classList.toggle('active', isSelected);
			btn.setAttribute('aria-checked', isSelected ? 'true' : 'false');
		});

		getGroupOrder().forEach(function (group) {
			updateGroupLabel(group, selected[group] || '');
		});
	}

	function updateSummary(match) {
		if (!summaryEl) {
			return;
		}

		var parts = getGroupOrder().map(function (group) {
			return selected[group] || '';
		}).filter(Boolean);

		if (parts.length === 0) {
			summaryEl.classList.add('d-none');
			summaryEl.textContent = '';
			return;
		}

		summaryEl.classList.remove('d-none');
		summaryEl.textContent = parts.join(' / ');

		if (match && match.sku) {
			summaryEl.textContent += ' (' + match.sku + ')';
		}
	}

	function updateUI() {
		while (clearInvalidSelections()) {
			// BoÅŸaltÄ±lan seÃ§imler sonrasÄ± diÄŸer gruplarÄ± yeniden kontrol et
		}

		var match = findMatch();
		var oldPriceHtml = match ? (match.old_price_formatted || '') : baseOldPriceHtml;
		var discount = match && match.has_discount
			? Math.round((match.old_price - match.price) * 100 / match.old_price)
			: 0;
		var discountText = match ? (discount > 0 ? '-%' + discount : '') : baseDiscountText;

		if (oldPriceEl) {
			oldPriceEl.innerHTML = oldPriceHtml;
			oldPriceEl.classList.toggle('d-none', !oldPriceHtml);
		}

		if (discountEl) {
			discountEl.textContent = discountText;
			discountEl.classList.toggle('d-none', !discountText);
		}

		refreshOptionStates();

		if (match) {
			if (hidden) {
				hidden.value = String(match.id_variation);
			}

			if (priceEl && match.price_formatted) {
				priceEl.innerHTML = match.price_formatted;
			}

			if (qtyInput) {
				qtyInput.dataset.max = String(match.stock);
				var current = parseInt(qtyInput.value, 10) || 1;
				qtyInput.value = String(Math.min(Math.max(1, current), match.stock));
			}

			if (qtyPicker) {
				qtyPicker.classList.remove('d-none');
			}

			addBtns.forEach(function (addBtn) {
				addBtn.disabled = !match.in_stock;
				addBtn.dataset.variation = String(match.id_variation);
			});

			if (hint) {
				hint.textContent = match.in_stock ? '' : t('outOfStock', 'TÃ¼kendi');
			}

			updateSummary(match);
		} else {
			if (hidden) {
				hidden.value = '0';
			}

			if (priceEl) {
				priceEl.innerHTML = basePriceHtml;
			}

			if (qtyPicker) {
				qtyPicker.classList.add('d-none');
			}

			addBtns.forEach(function (addBtn) {
				addBtn.disabled = true;
				addBtn.dataset.variation = '0';
			});

			if (hint) {
				hint.textContent = optionKeys(selected).length > 0 && optionKeys(selected).length < requiredGroups
					? t('selectOptions', 'LÃ¼tfen tÃ¼m seÃ§enekleri belirleyin')
					: t('selectOptions', 'LÃ¼tfen seÃ§enekleri belirleyin');
			}

			updateSummary(null);
		}
	}

	root.addEventListener('click', function (event) {
		var btn = event.target.closest('.product-variation-option');

		if (!btn || btn.disabled) {
			return;
		}

		var group = btn.getAttribute('data-group');
		var value = btn.getAttribute('data-value');

		if (!group || !value) {
			return;
		}

		selected[group] = value;
		updateUI();
	});

	updateUI();
})();

(function () {
	var root = document.getElementById('productOptions');
	if (!root) {
		return;
	}

	function optionsValid() {
		var groups = root.querySelectorAll('.product-option-group[data-required="1"]');
		for (var i = 0; i < groups.length; i++) {
			var input = groups[i].querySelector('.product-option-input');
			if (!input || !String(input.value || '').trim()) {
				return false;
			}
		}
		return true;
	}

	function syncBuy() {
		var valid = optionsValid();
		document.querySelectorAll('.addtocart.requires-options').forEach(function (btn) {
			if (btn.classList.contains('requires-variation')) {
				var variationId = parseInt(btn.getAttribute('data-variation'), 10) || 0;
				if (variationId <= 0) {
					btn.disabled = true;
					return;
				}
			}
			btn.disabled = !valid;
		});
		var hint = document.getElementById('optionHint');
		if (hint) {
			hint.textContent = valid ? '' : (root.getAttribute('data-select-hint') || '');
		}
	}

	root.addEventListener('click', function (event) {
		var btn = event.target.closest('.product-option-btn');
		if (!btn || btn.disabled) {
			return;
		}
		var groupEl = btn.closest('.product-option-group');
		var input = groupEl ? groupEl.querySelector('.product-option-input') : null;
		if (!groupEl || !input) {
			return;
		}
		input.value = btn.getAttribute('data-value') || '';
		var label = groupEl.querySelector('.product-option-selected');
		if (label) {
			label.textContent = input.value ? ': ' + input.value : '';
		}
		groupEl.querySelectorAll('.product-option-btn').forEach(function (item) {
			var on = item === btn;
			item.classList.toggle('selected', on);
			item.classList.toggle('active', on);
			item.setAttribute('aria-checked', on ? 'true' : 'false');
		});
		syncBuy();
	});

	document.addEventListener('click', function (event) {
		if (event.target.closest('#productVariations .product-variation-option')) {
			window.setTimeout(syncBuy, 0);
		}
	});

	syncBuy();
})();
