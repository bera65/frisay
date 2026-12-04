(() => {
	'use strict';

	const root = document.getElementById('orderPacking');
	if (!root) {
		return;
	}

	const orderForm = document.getElementById('packingOrderSearch');
	const orderCode = document.getElementById('packingOrderCode');
	const orderRows = document.getElementById('packingOrderRows');
	const orderCount = document.getElementById('packingOrderCount');
	const empty = document.getElementById('packingEmpty');
	const toastElement = document.getElementById('packingToast');
	const toastMessage = document.getElementById('packingToastMessage');
	const toast = bootstrap.Toast.getOrCreateInstance(toastElement, { animation: false, delay: 4000 });
	const modalElement = document.getElementById('packingModal');
	const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
	const modalTitle = document.getElementById('packingModalTitle');
	const scanForm = document.getElementById('packingProductScan');
	const quantity = document.getElementById('packingQuantity');
	const barcode = document.getElementById('packingBarcode');
	const itemRows = document.getElementById('packingItems');
	const retry = document.getElementById('packingRetry');
	const numberFormat = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 3 });
	const tones = {
		accepted: { volume: 0.17, notes: [[660, 0, 0.12]] },
		error: { volume: 0.19, notes: [[440, 0, 0.10], [330, 0.12, 0.14]] },
		complete: { volume: 0.18, notes: [[523, 0, 0.11], [659, 0.12, 0.11], [784, 0.24, 0.20]] }
	};

	let order = null;
	let finding = false;
	let saving = false;
	let audio;
	let activeNotes = [];

	function unlockAudio() {
		const AudioContext = window.AudioContext || window.webkitAudioContext;
		if (!AudioContext || audio?.state === 'running') {
			return;
		}
		try {
			audio ??= new AudioContext();
			audio.resume().catch(() => {});
		} catch {
			// Visual alerts remain available when audio is unavailable.
		}
	}

	function playTone(signal) {
		if (audio?.state !== 'running') {
			return;
		}

		const now = audio.currentTime;
		for (const note of activeNotes) {
			note.stop(now);
		}
		activeNotes = [];

		const { volume, notes } = tones[signal];
		for (const [frequency, delay, duration] of notes) {
			const start = now + delay;
			const note = audio.createOscillator();
			const gain = audio.createGain();
			note.type = 'sine';
			note.frequency.value = frequency;
			gain.gain.setValueAtTime(0, start);
			gain.gain.linearRampToValueAtTime(volume, start + 0.02);
			gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
			note.connect(gain);
			gain.connect(audio.destination);
			note.onended = () => {
				note.disconnect();
				gain.disconnect();
				activeNotes = activeNotes.filter(active => active !== note);
			};
			activeNotes.push(note);
			note.start(start);
			note.stop(start + duration);
		}
	}

	function notify(text, signal) {
		toastElement.classList.toggle('packing-toast-error', signal === 'error');
		toastElement.classList.toggle('packing-toast-success', signal !== 'error');
		toastMessage.textContent = text;
		toast.show();
		playTone(signal);
	}

	function focusOrderCode() {
		orderCode.focus();
		orderCode.select();
	}

	function focusBarcode() {
		barcode.focus();
		barcode.select();
	}

	async function request(data) {
		const response = await fetch(root.dataset.url, {
			method: 'POST',
			headers: { Accept: 'application/json' },
			body: new URLSearchParams({ ...data, token: root.dataset.token })
		});
		if (!response.headers.get('Content-Type')?.includes('application/json')) {
			throw new Error('Sunucudan beklenen yanıt alınamadı. Yönetici oturumunu kontrol edin.');
		}
		const result = await response.json();
		if (!result.success) {
			throw new Error(result.message);
		}
		return result;
	}

	function paintItem(item) {
		const done = item.packed === item.quantity;
		item.row.classList.toggle('table-success', done);
		item.progress.textContent = numberFormat.format(item.packed / 1000) + ' / ' + numberFormat.format(item.quantity / 1000);
		item.button.hidden = done;
		item.check.hidden = !done;
	}

	function renderItem(item) {
		item.packed = 0;
		item.row = itemRows.insertRow();
		const label = item.row.insertCell();
		label.textContent = item.name + (item.variation ? ' · ' + item.variation : '');
		if (item.barcode) {
			const code = document.createElement('small');
			code.className = 'd-block text-muted';
			code.textContent = item.barcode;
			label.append(code);
		}
		item.progress = item.row.insertCell();
		item.progress.className = 'text-nowrap';
		const actions = item.row.insertCell();
		actions.className = 'text-end';

		item.button = document.createElement('button');
		item.button.type = 'button';
		item.button.className = 'btn btn-sm btn-outline-primary text-nowrap';
		item.button.textContent = 'Adet ekle';
		item.button.addEventListener('click', () => addQuantity([item]));
		item.check = document.createElement('span');
		item.check.className = 'text-success fw-bold text-nowrap';
		item.check.textContent = '✓ Tamam';
		actions.append(item.button, item.check);
		paintItem(item);
	}

	async function openOrder(data) {
		if (finding || order) {
			return;
		}
		finding = true;
		toast.hide();
		try {
			order = await request({ action: 'find', ...data });
			orderCode.value = '';
			modalTitle.textContent = 'Sipariş ' + (order.reference || '#' + order.id);
			quantity.value = '1';
			barcode.value = '';
			retry.hidden = true;
			itemRows.replaceChildren();
			order.items.forEach(renderItem);
			modal.show();
		} catch (error) {
			notify(error.message, 'error');
			focusOrderCode();
		} finally {
			finding = false;
		}
	}

	function addQuantity(items) {
		if (saving || !order || !quantity.reportValidity()) {
			return;
		}
		const wanted = Math.round(quantity.valueAsNumber * 1000);
		const available = items.reduce((total, item) => total + item.quantity - item.packed, 0);
		if (wanted <= 0 || wanted > available) {
			notify(available ? 'Girilen adet, kalan adetten fazla.' : 'Bu ürünün paketlemesi tamamlandı.', 'error');
			focusBarcode();
			return;
		}

		let remaining = wanted;
		for (const item of items) {
			const added = Math.min(remaining, item.quantity - item.packed);
			item.packed += added;
			remaining -= added;
			paintItem(item);
		}

		quantity.value = '1';
		barcode.value = '';
		if (order.items.every(item => item.packed === item.quantity)) {
			savePacking();
		} else {
			notify(items[0].name + ' · ' + numberFormat.format(wanted / 1000) + ' adet eklendi.', 'accepted');
			focusBarcode();
		}
	}

	async function savePacking() {
		if (saving || !order) {
			return;
		}
		saving = true;
		retry.hidden = true;
		quantity.disabled = true;
		barcode.disabled = true;
		try {
			const quantities = Object.fromEntries(order.items.map(item => [item.id, item.packed]));
			await request({ action: 'complete', id_order: order.id, quantities: JSON.stringify(quantities) });
			orderRows.querySelector(`[data-order-id="${order.id}"]`)?.remove();
			orderCount.textContent = Math.max(0, Number(orderCount.textContent) - 1);
			empty.hidden = Boolean(orderRows.querySelector('[data-order-id]'));
			const reference = order.reference || '#' + order.id;
			notify(reference + ' paketlendi ve Hazırlanıyor durumuna alındı.', 'complete');
			saving = false;
			modal.hide();
		} catch (error) {
			notify(error.message, 'error');
			retry.hidden = false;
			retry.focus();
		} finally {
			saving = false;
		}
	}

	root.addEventListener('keydown', unlockAudio);
	root.addEventListener('click', unlockAudio, true);
	orderForm.addEventListener('submit', event => {
		event.preventDefault();
		const code = orderCode.value.trim();
		if (code) {
			openOrder({ code });
		}
	});
	orderRows.addEventListener('click', event => {
		const button = event.target.closest('[data-pack-order]');
		if (button) {
			openOrder({ id_order: button.dataset.packOrder });
		}
	});
	quantity.addEventListener('keydown', event => {
		if (event.key === 'Enter') {
			event.preventDefault();
			if (quantity.reportValidity()) {
				focusBarcode();
			}
		}
	});
	quantity.addEventListener('invalid', () => {
		notify('Geçerli bir adet girin.', 'error');
	});
	scanForm.addEventListener('submit', event => {
		event.preventDefault();
		if (!order || saving) {
			return;
		}
		const code = barcode.value.trim();
		const matches = order.items.filter(item => code && item.barcode === code);
		if (matches.length === 0) {
			notify('Bu barkod siparişteki ürünlerle eşleşmedi.', 'error');
			focusBarcode();
			return;
		}
		if (new Set(matches.map(item => item.product)).size > 1) {
			notify('Bu barkod birden fazla üründe kayıtlı. İlgili ürünün Adet ekle düğmesini kullanın.', 'error');
			focusBarcode();
			return;
		}
		addQuantity(matches);
	});
	retry.addEventListener('click', savePacking);
	modalElement.addEventListener('shown.bs.modal', focusBarcode);
	modalElement.addEventListener('hide.bs.modal', event => {
		if (saving) {
			event.preventDefault();
		}
	});
	modalElement.addEventListener('hidden.bs.modal', () => {
		order = null;
		quantity.disabled = false;
		barcode.disabled = false;
		focusOrderCode();
	});
	if (document.activeElement === document.body) {
		focusOrderCode();
	}
})();
