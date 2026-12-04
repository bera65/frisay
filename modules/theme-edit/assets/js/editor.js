(function () {
	'use strict';

	var root = document.getElementById('themeEdit');
	var stateElement = document.getElementById('themeEditState');
	if (!root || !stateElement) return;

	var state = JSON.parse(stateElement.textContent);
	var list = document.getElementById('themeEditList');
	var frame = document.getElementById('themeEditFrame');
	var status = document.getElementById('themeEditStatus');
	var publish = document.getElementById('themeEditPublish');
	var restore = document.getElementById('themeEditRestore');
	var mobile = document.getElementById('themeEditMobile');
	var fields = {
		image: document.getElementById('themeEditBannerImage'),
		link: document.getElementById('themeEditBannerLink'),
		alt: document.getElementById('themeEditBannerAlt')
	};
	var dragged = null;
	var previewTimer;
	var previewRequest;
	var saving = false;
	var flashKey = 'theme-edit-flash:' + root.dataset.url;

	Object.keys(fields).forEach(function (key) {
		fields[key].value = state.banner[key] || '';
	});

	function layout() {
		var banner = {};
		Object.keys(fields).forEach(function (key) {
			banner[key] = fields[key].value.trim();
		});
		return {
			order: state.blocks.map(function (block) { return block.id; }),
			banner: banner
		};
	}

	var saved = JSON.stringify(layout());
	function setStatus(message, error) {
		status.textContent = message;
		status.classList.toggle('text-danger', !!error);
	}

	function syncButtons() {
		publish.disabled = saving || !state.canPublish || JSON.stringify(layout()) === saved;
		restore.disabled = saving || !state.canPublish || !state.canRestore;
	}

	function send(operation, signal) {
		var form = new URLSearchParams({
			operation: operation,
			token: document.getElementById('themeEditToken').value,
			version: state.version,
			layout: JSON.stringify(layout())
		});
		return fetch(root.dataset.url, {
			method: 'POST', credentials: 'same-origin', body: form, signal: signal,
			headers: { Accept: 'application/json' }
		}).then(function (response) {
			return response.json();
		}).then(function (result) {
			if (!result.success) throw new Error(result.message);
			return result;
		});
	}

	function refreshPreview() {
		clearTimeout(previewTimer);
		if (saving) return;
		if (previewRequest) previewRequest.abort();
		var request = new AbortController();
		previewRequest = request;
		setStatus('Önizleme hazırlanıyor…');
		send('preview', request.signal).then(function (result) {
			if (request.signal.aborted) return;
			frame.src = result.preview;
			setStatus(JSON.stringify(layout()) === saved ? '' : 'Yayımlanmamış değişiklik var.');
		}).catch(function (error) {
			if (!request.signal.aborted) setStatus(error.message, true);
		});
	}

	function change() {
		syncButtons();
		clearTimeout(previewTimer);
		if (previewRequest) previewRequest.abort();
		previewTimer = setTimeout(refreshPreview, 320);
	}

	function move(from, to) {
		var moved = state.blocks.splice(from, 1)[0];
		state.blocks.splice(to, 0, moved);
		renderList();
		change();
	}

	function renderList() {
		list.replaceChildren();
		state.blocks.forEach(function (block, index) {
			var row = document.createElement('li');
			row.className = 'theme-edit__block';
			var handle = document.createElement('span');
			handle.className = 'theme-edit__handle';
			handle.textContent = '⠿';
			handle.draggable = true;
			handle.title = 'Sürükle';
			handle.setAttribute('aria-hidden', 'true');
			handle.addEventListener('dragstart', function (event) {
				dragged = index;
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData('text/plain', block.id);
			});
			handle.addEventListener('dragend', function () {
				dragged = null;
				list.querySelectorAll('.is-target').forEach(function (item) { item.classList.remove('is-target'); });
			});
			row.addEventListener('dragover', function (event) {
				if (dragged === null || dragged === index) return;
				event.preventDefault();
				event.dataTransfer.dropEffect = 'move';
				row.classList.add('is-target');
			});
			row.addEventListener('dragleave', function () { row.classList.remove('is-target'); });
			row.addEventListener('drop', function (event) {
				if (dragged === null || dragged === index) return;
				event.preventDefault();
				var from = dragged;
				dragged = null;
				move(from, index);
			});

			var title = document.createElement('span');
			title.textContent = block.label;
			var controls = document.createElement('div');
			controls.className = 'd-flex gap-1';
			[-1, 1].forEach(function (direction) {
				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'btn btn-sm btn-outline-secondary';
				button.textContent = direction < 0 ? '↑' : '↓';
				button.setAttribute('aria-label', block.label + (direction < 0 ? ' yukarı' : ' aşağı'));
				button.disabled = index + direction < 0 || index + direction >= state.blocks.length;
				button.addEventListener('click', function () {
					var next = index + direction;
					move(index, next);
					var buttons = list.children[next].querySelectorAll('button');
					var preferred = buttons[direction < 0 ? 0 : 1];
					(preferred.disabled ? buttons[direction < 0 ? 1 : 0] : preferred).focus();
				});
				controls.appendChild(button);
			});
			row.append(handle, title, controls);
			list.appendChild(row);
		});
	}

	function save(operation) {
		if (saving) return;
		saving = true;
		syncButtons();
		clearTimeout(previewTimer);
		if (previewRequest) previewRequest.abort();
		setStatus(operation === 'restore' ? 'Şablon geri yükleniyor…' : 'Smarty şablonu doğrulanıyor…');
		send(operation).then(function (result) {
			sessionStorage.setItem(flashKey, result.message);
			window.location.reload();
		}).catch(function (error) {
			saving = false;
			syncButtons();
			setStatus(error.message, true);
		});
	}

	Object.keys(fields).forEach(function (key) {
		fields[key].addEventListener('input', change);
	});
	document.getElementById('themeEditRefresh').addEventListener('click', refreshPreview);
	mobile.addEventListener('click', function () {
		mobile.setAttribute('aria-pressed', String(frame.classList.toggle('is-mobile')));
	});
	publish.addEventListener('click', function () { save('publish'); });
	restore.addEventListener('click', function () {
		if (window.confirm('Önceki home.tpl sürümü mağazada yayımlansın mı?')) save('restore');
	});
	frame.addEventListener('load', function () {
		var preview = frame.contentDocument;
		if (!preview) return;
		preview.addEventListener('submit', function (event) { event.preventDefault(); }, true);
		preview.addEventListener('click', function (event) {
			var link = event.target.closest('a[href]');
			if (link && link.getAttribute('href').charAt(0) !== '#') event.preventDefault();
		}, true);
	});

	renderList();
	syncButtons();
	frame.src = state.preview;
	var flash = sessionStorage.getItem(flashKey);
	if (flash) {
		setStatus(flash);
		sessionStorage.removeItem(flashKey);
	} else if (!state.canPublish) {
		setStatus('Bu ortamda tema dosyasına yazılamıyor.', true);
	}
})();
