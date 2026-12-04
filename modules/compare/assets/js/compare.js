(function () {
	'use strict';

	const storageKey = 'fshop.compare:' + domain;
	const clearPage = document.querySelector('[data-compare-clear-page]');
	if (document.body.id === 'compare-products') {
		if (clearPage) {
			clearPage.addEventListener('click', function () {
				try {
					localStorage.removeItem(storageKey);
				} catch (error) {
					// The URL selection can still be cleared without storage.
				}
				window.location.replace(clearPage.dataset.compareClearPage);
			});
		}
		return;
	}

	const limit = 4;
	const cardSelector = '.product-card';
	let selected = [];
	let statusTimer;

	try {
		const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
		if (Array.isArray(saved)) {
			selected = saved.filter((item, index) => item && /^[1-9]\d{0,9}$/.test(item.id)
				&& typeof item.name === 'string' && typeof item.image === 'string'
				&& saved.findIndex(entry => entry && entry.id === item.id) === index).slice(0, limit);
		}
	} catch (error) {
		// Comparison still works for the current page when storage is unavailable.
	}

	const panel = document.createElement('aside');
	panel.className = 'fshop-compare-bar';
	panel.setAttribute('aria-label', 'Ürün karşılaştırma');
	panel.innerHTML = '<div class="fshop-compare-slots"></div><div class="fshop-compare-summary"><strong></strong><small>En fazla 4 ürün</small></div>'
		+ '<button type="button" data-compare-open class="btn btn-primary">Karşılaştır →</button>';
	const slots = panel.querySelector('.fshop-compare-slots');
	const count = panel.querySelector('strong');
	const open = panel.querySelector('[data-compare-open]');
	const status = document.createElement('div');
	status.className = 'fshop-compare-status';
	status.setAttribute('role', 'status');
	document.body.append(panel, status);

	function syncButtons() {
		document.querySelectorAll('[data-compare-id]').forEach(button => {
			const active = selected.some(item => item.id === button.dataset.compareId);
			button.setAttribute('aria-pressed', String(active));
			button.textContent = active ? 'Seçildi ✓' : 'Karşılaştır';
		});
	}

	function render() {
		panel.hidden = selected.length === 0;
		count.textContent = selected.length + ' ürün seçildi';
		open.disabled = selected.length < 2;
		slots.replaceChildren();
		for (let index = 0; index < limit; index += 1) {
			const slot = document.createElement('div');
			slot.className = 'fshop-compare-slot';
			const item = selected[index];
			if (item) {
				if (/^https?:\/\//i.test(item.image)) {
					const image = document.createElement('img');
					image.src = item.image;
					image.alt = item.name;
					slot.append(image);
				}
				const remove = document.createElement('button');
				remove.type = 'button';
				remove.dataset.compareRemove = item.id;
				remove.setAttribute('aria-label', item.name + ' ürününü kaldır');
				remove.textContent = '×';
				slot.append(remove);
			}
			slots.append(slot);
		}
		syncButtons();
	}

	function announce(message) {
		clearTimeout(statusTimer);
		status.textContent = message;
		statusTimer = setTimeout(() => { status.textContent = ''; }, 2800);
	}

	function update(message) {
		try {
			localStorage.setItem(storageKey, JSON.stringify(selected));
		} catch (error) {
			// The in-memory selection remains usable.
		}
		render();
		announce(message);
	}

	function attachButtons(root) {
		const cards = Array.from(root.querySelectorAll(cardSelector));
		if (root.matches && root.matches(cardSelector)) {
			cards.unshift(root);
		}
		cards.forEach(card => {
			const quickView = card.querySelector('[data-ms-quickview]');
			const visual = card.querySelector('.ms-card__visual');
			if (!quickView || !visual || visual.querySelector('[data-compare-id]')) {
				return;
			}
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'fshop-compare-toggle fshop-compare-toggle--card';
			button.dataset.compareId = quickView.dataset.msQuickview;
			visual.append(button);
		});
	}

	document.addEventListener('click', function (event) {
		const toggle = event.target.closest('[data-compare-id]');
		const remove = event.target.closest('[data-compare-remove]');
		if (toggle || remove) {
			const id = toggle ? toggle.dataset.compareId : remove.dataset.compareRemove;
			if (selected.some(item => item.id === id)) {
				selected = selected.filter(item => item.id !== id);
				update('Ürün seçimden çıkarıldı.');
				if (remove) {
					const nextControl = slots.querySelector('button');
					if (nextControl) nextControl.focus();
				}
			} else if (toggle && selected.length < limit) {
				const card = toggle.closest(cardSelector);
				const image = card ? card.querySelector('.ms-card__media img') : document.getElementById('main-display');
				const title = card ? card.querySelector('.ms-card__title') : document.querySelector('.ms-product__title');
				selected.push({ id, name: title ? title.textContent.trim() : 'Ürün', image: image ? image.src : '' });
				update('Ürün karşılaştırmaya eklendi.');
			} else if (toggle) {
				announce('En fazla 4 ürün seçebilirsiniz.');
			}
		}

		if (event.target.closest('[data-compare-clear]')) {
			selected = [];
			update('Karşılaştırma seçimi temizlendi.');
		}
	});

	open.addEventListener('click', function () {
		const url = new URL('compare-products', domain);
		url.searchParams.set('ids', selected.map(item => item.id).join(','));
		window.location.assign(url.href);
	});

	attachButtons(document);
	render();
	new MutationObserver(records => {
		let updated = false;
		records.forEach(record => record.addedNodes.forEach(node => {
			if (node.nodeType === 1 && (node.matches(cardSelector) || node.querySelector(cardSelector))) {
				attachButtons(node);
				updated = true;
			}
		}));
		if (updated) syncButtons();
	}).observe(document.body, { childList: true, subtree: true });
})();
