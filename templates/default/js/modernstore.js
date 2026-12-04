(function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function initHero() {
		var stage = document.querySelector('[data-ms-hero]');
		if (!stage) {
			return;
		}
		var slides = Array.prototype.slice.call(stage.querySelectorAll('[data-ms-slide]'));
		var dots = Array.prototype.slice.call(stage.querySelectorAll('[data-ms-dot]'));
		if (slides.length < 2) {
			return;
		}
		var current = 0;
		var timer = null;
		var delay = 6000;

		function show(index) {
			current = (index + slides.length) % slides.length;
			slides.forEach(function (slide, i) {
				var active = i === current;
				slide.classList.toggle('is-active', active);
				slide.setAttribute('aria-hidden', active ? 'false' : 'true');
				slide.querySelectorAll('a, button').forEach(function (el) {
					if (active) {
						el.removeAttribute('tabindex');
					} else {
						el.setAttribute('tabindex', '-1');
					}
				});
			});
			dots.forEach(function (dot, i) {
				dot.classList.toggle('is-active', i === current);
				dot.setAttribute('aria-current', i === current ? 'true' : 'false');
			});
		}

		function stop() {
			if (timer) {
				clearInterval(timer);
				timer = null;
			}
		}

		function start() {
			if (reduceMotion) {
				return;
			}
			stop();
			timer = setInterval(function () {
				show(current + 1);
			}, delay);
		}

		var prev = stage.querySelector('[data-ms-prev]');
		var next = stage.querySelector('[data-ms-next]');
		if (prev) {
			prev.addEventListener('click', function () { show(current - 1); start(); });
		}
		if (next) {
			next.addEventListener('click', function () { show(current + 1); start(); });
		}
		dots.forEach(function (dot) {
			dot.addEventListener('click', function () {
				show(parseInt(dot.getAttribute('data-ms-dot'), 10) || 0);
				start();
			});
		});

		stage.addEventListener('mouseenter', stop);
		stage.addEventListener('mouseleave', start);
		stage.addEventListener('focusin', stop);
		stage.addEventListener('focusout', start);

		var touchX = null;
		stage.addEventListener('touchstart', function (e) {
			touchX = e.touches[0].clientX;
		}, { passive: true });
		stage.addEventListener('touchend', function (e) {
			if (touchX === null) {
				return;
			}
			var dx = e.changedTouches[0].clientX - touchX;
			touchX = null;
			if (Math.abs(dx) > 45) {
				show(current + (dx < 0 ? 1 : -1));
				start();
			}
		}, { passive: true });

		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				stop();
			} else {
				start();
			}
		});

		show(0);
		start();
	}

	function initStickyHeader() {
		var header = document.getElementById('msHeader');
		if (!header) {
			return;
		}
		var ticking = false;
		function update() {
			ticking = false;
			header.classList.toggle('is-stuck', (window.scrollY || window.pageYOffset) > 8);
		}
		window.addEventListener('scroll', function () {
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(update);
			}
		}, { passive: true });
		update();
	}

	function initNav() {
		var items = Array.prototype.slice.call(document.querySelectorAll('.ms-nav__item--mega, .ms-nav__item--drop'));
		if (!items.length) {
			return;
		}

		function closeAll(except) {
			items.forEach(function (item) {
				if (item !== except) {
					item.classList.remove('is-open');
					var t = item.querySelector('.ms-nav__link');
					if (t && t.hasAttribute('aria-expanded')) {
						t.setAttribute('aria-expanded', 'false');
					}
				}
			});
		}

		items.forEach(function (item) {
			var trigger = item.querySelector('.ms-nav__link');
			if (!trigger) {
				return;
			}
			var isToggle = trigger.tagName === 'BUTTON' || trigger.tagName === 'SPAN';
			if (isToggle) {
				trigger.addEventListener('click', function (e) {
					e.preventDefault();
					var open = !item.classList.contains('is-open');
					closeAll(item);
					item.classList.toggle('is-open', open);
					if (trigger.hasAttribute('aria-expanded')) {
						trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
					}
				});
				trigger.addEventListener('keydown', function (e) {
					if (e.key === 'Enter' || e.key === ' ') {
						e.preventDefault();
						trigger.click();
					}
				});
			}
			item.addEventListener('mouseleave', function () {
				item.classList.remove('is-open');
				if (trigger.hasAttribute('aria-expanded')) {
					trigger.setAttribute('aria-expanded', 'false');
				}
			});
		});

		document.addEventListener('click', function (e) {
			if (!e.target.closest('.ms-nav__item')) {
				closeAll(null);
			}
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				var openItem = document.querySelector('.ms-nav__item.is-open');
				closeAll(null);
				if (openItem) {
					var t = openItem.querySelector('.ms-nav__link');
					if (t) {
						t.focus();
					}
				}
			}
		});
	}

	function initNavFit() {
		var nav = document.querySelector('.ms-nav');
		var list = nav ? nav.querySelector('.ms-nav__list') : null;
		if (!list) {
			return;
		}
		var items = Array.prototype.slice.call(list.children).filter(function (li) {
			return !li.classList.contains('ms-nav__item--mega');
		});
		if (!items.length) {
			return;
		}

		function fit() {
			items.forEach(function (li) {
				li.classList.remove('is-overflow');
			});
			if (window.getComputedStyle(nav).display === 'none') {
				return;
			}
			for (var i = items.length - 1; i >= 0 && list.scrollWidth > nav.clientWidth + 1; i--) {
				items[i].classList.add('is-overflow');
			}
		}

		var timer = null;
		window.addEventListener('resize', function () {
			clearTimeout(timer);
			timer = setTimeout(fit, 120);
		});
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(fit);
		}
		window.addEventListener('load', fit);
		fit();
	}

	function initRails() {
		document.querySelectorAll('[data-ms-rail]').forEach(function (rail) {
			var track = rail.querySelector('.ms-rail__track');
			var prev = rail.querySelector('[data-ms-rail-prev]');
			var next = rail.querySelector('[data-ms-rail-next]');
			if (!track) {
				return;
			}

			function step() {
				var item = track.querySelector('.ms-rail__item');
				if (!item) {
					return track.clientWidth * 0.8;
				}
				var gap = parseFloat(window.getComputedStyle(track).columnGap) || 16;
				var perView = Math.max(1, Math.round(track.clientWidth / (item.getBoundingClientRect().width + gap)));
				return (item.getBoundingClientRect().width + gap) * Math.max(1, perView - 1);
			}

			function sync() {
				var max = track.scrollWidth - track.clientWidth - 2;
				if (prev) {
					prev.disabled = track.scrollLeft <= 2;
				}
				if (next) {
					next.disabled = track.scrollLeft >= max;
				}
			}

			if (prev) {
				prev.addEventListener('click', function () {
					track.scrollBy({ left: -step(), behavior: reduceMotion ? 'auto' : 'smooth' });
				});
			}
			if (next) {
				next.addEventListener('click', function () {
					track.scrollBy({ left: step(), behavior: reduceMotion ? 'auto' : 'smooth' });
				});
			}
			track.addEventListener('scroll', sync, { passive: true });
			window.addEventListener('resize', sync);
			sync();
		});
	}

	function initProductOptions() {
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
	}

	function setSearchPanel(open) {
		var panel = document.getElementById('blSearchPanel');
		if (!panel) {
			return false;
		}
		panel.classList.toggle('is-open', open);
		panel.setAttribute('aria-hidden', open ? 'false' : 'true');
		document.querySelectorAll('[data-bl-search-toggle]').forEach(function (btn) {
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		document.querySelectorAll('[data-ms-focus-search]').forEach(function (btn) {
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		if (open) {
			var input = document.getElementById('smSearchMobile') || document.getElementById('smSearchDesktop');
			if (input) {
				setTimeout(function () { input.focus(); }, 30);
			}
		}
		return true;
	}

	function initTrending() {
		document.querySelectorAll('[data-nx-trending]').forEach(function (section) {
			var tabs = section.querySelectorAll('[data-nx-category]');
			var panels = section.querySelectorAll('[data-nx-panel]');
			tabs.forEach(function (tab) {
				tab.addEventListener('click', function () {
					var selected = tab.getAttribute('data-nx-category');
					tabs.forEach(function (item) {
						var active = item === tab;
						item.classList.toggle('is-active', active);
						item.setAttribute('aria-selected', active ? 'true' : 'false');
					});
					panels.forEach(function (panel) {
						var active = panel.getAttribute('data-nx-panel') === selected;
						panel.hidden = !active;
						panel.classList.toggle('is-active', active);
						if (active) {
							var track = panel.querySelector('.ms-rail__track');
							if (track) track.scrollLeft = 0;
						}
					});
				});
			});
		});
	}

	function initSearchFocus() {
		document.querySelectorAll('[data-bl-search-toggle]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var panel = document.getElementById('blSearchPanel');
				setSearchPanel(!!(panel && !panel.classList.contains('is-open')));
			});
		});

		document.addEventListener('keydown', function (event) {
			var panel = document.getElementById('blSearchPanel');
			if (event.key === 'Escape' && panel && panel.classList.contains('is-open')) {
				setSearchPanel(false);
			}
		});

		document.querySelectorAll('[data-ms-focus-search]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var panel = document.getElementById('blSearchPanel');
				if (panel && window.matchMedia('(max-width: 767.98px)').matches) {
					setSearchPanel(!panel.classList.contains('is-open'));
					return;
				}
				window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
				if (setSearchPanel(true)) {
					return;
				}
				var input = document.getElementById('smSearchMobile') || document.getElementById('smSearchDesktop');
				if (!input) {
					window.location.href = (window.baseDir || '/') + 'search';
					return;
				}
				setTimeout(function () {
					input.focus();
				}, reduceMotion ? 0 : 250);
			});
		});

		document.querySelectorAll('[data-ms-close-search]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				setSearchPanel(false);
			});
		});
	}

	function initQuickView() {
		var root = document.getElementById('msQuickView');
		var body = document.getElementById('msQvBody');
		if (!root || !body) {
			return;
		}

		var lastTrigger = null;
		var requestId = 0;

		function label(name, fallback) {
			return root.getAttribute(name) || fallback;
		}

		function close() {
			root.hidden = true;
			document.body.classList.remove('ms-qv-open');
			body.replaceChildren();
			if (lastTrigger) {
				lastTrigger.focus();
			}
		}

		function open() {
			root.hidden = false;
			document.body.classList.add('ms-qv-open');
			var closeBtn = root.querySelector('.ms-qv__close');
			if (closeBtn) {
				closeBtn.focus();
			}
		}

		function el(tag, className, text) {
			var node = document.createElement(tag);
			if (className) {
				node.className = className;
			}
			if (text != null) {
				node.textContent = text;
			}
			return node;
		}

		function choiceButtons(group, kind) {
			var wrap = el('div', 'ms-qv__group');
			wrap.setAttribute('data-qv-kind', kind);
			wrap.setAttribute('data-group', group.name || '');
			if (group.required) {
				wrap.setAttribute('data-required', '1');
			}
			wrap.appendChild(el('span', 'ms-qv__label', group.name || ''));
			var choices = el('div', 'ms-qv__choices');
			(group.values || []).forEach(function (value) {
				var btn = el('button', 'ms-qv__choice', String(value));
				btn.type = 'button';
				btn.setAttribute('data-value', String(value));
				choices.appendChild(btn);
			});
			wrap.appendChild(choices);
			return wrap;
		}

		function render(product) {
			body.replaceChildren();
			var layout = el('div', 'ms-qv__layout');
			var media = el('div', 'ms-qv__media');
			var img = document.createElement('img');
			img.src = product.image_url || '';
			img.alt = product.product_name || '';
			media.appendChild(img);

			var copy = el('div', 'ms-qv__copy');
			if (product.category_name) {
				copy.appendChild(el('span', 'ms-qv__brand', product.category_name));
			}
			var title = el('h2', 'ms-qv__title', product.product_name || '');
			title.id = 'msQvTitle';
			copy.appendChild(title);
			if (product.short_description) {
				copy.appendChild(el('p', 'ms-qv__text', product.short_description));
			}

			var priceBox = el('div', 'ms-qv__price');
			var price = el('span', 'ms-price', product.price_formatted || '');
			priceBox.appendChild(price);
			var oldPrice = el('span', 'ms-price-old', product.has_discount ? (product.old_price_formatted || '') : '');
			if (!product.has_discount) {
				oldPrice.hidden = true;
			}
			priceBox.appendChild(oldPrice);
			copy.appendChild(priceBox);

			(product.variation_groups || []).forEach(function (group) {
				copy.appendChild(choiceButtons(group, 'variation'));
			});
			(product.option_groups || []).forEach(function (group) {
				copy.appendChild(choiceButtons(group, 'option'));
			});

			var buy = null;
			var add = null;
			if (!window.hideStorePrices) {
			buy = el('div', 'ms-qv__buy');
			var qtyWrap = el('div', 'ms-qv__qty');
			var minus = el('button', '', '−');
			minus.type = 'button';
			minus.setAttribute('data-qv-qty', '-1');
			var qty = document.createElement('input');
			qty.type = 'number';
			qty.min = '1';
			qty.value = '1';
			qty.setAttribute('aria-label', 'Adet');
			var plus = el('button', '', '+');
			plus.type = 'button';
			plus.setAttribute('data-qv-qty', '1');
			qtyWrap.appendChild(minus);
			qtyWrap.appendChild(qty);
			qtyWrap.appendChild(plus);

			add = el('button', 'ms-qv__add', product.in_stock ? label('data-add', 'Sepete Ekle') : label('data-oos', 'Stokta yok'));
			add.type = 'button';
			add.disabled = !product.in_stock;
			buy.appendChild(qtyWrap);
			buy.appendChild(add);
			copy.appendChild(buy);
			}

			if (product.url) {
				var more = el('a', 'ms-qv__more', label('data-details', 'Ürünü görüntüle'));
				more.href = product.url;
				copy.appendChild(more);
			}

			layout.appendChild(media);
			layout.appendChild(copy);
			body.appendChild(layout);

			var selectedVar = {};
			var selectedOpt = {};

			function currentVariation() {
				var groups = product.variation_groups || [];
				if (!groups.length) {
					return { id: 0, item: null };
				}
				for (var i = 0; i < groups.length; i++) {
					if (!selectedVar[groups[i].name]) {
						return { id: 0, item: null };
					}
				}
				var items = product.variation_items || [];
				for (var n = 0; n < items.length; n++) {
					var options = items[n].options || {};
					var match = true;
					for (var g = 0; g < groups.length; g++) {
						if (options[groups[g].name] !== selectedVar[groups[g].name]) {
							match = false;
							break;
						}
					}
					if (match) {
						return { id: items[n].id_variation || 0, item: items[n] };
					}
				}
				return { id: 0, item: null };
			}

			function syncAdd() {
				var variation = currentVariation();
				var needsVariation = (product.variation_groups || []).length > 0;
				var optionsOk = true;
				(product.option_groups || []).forEach(function (group) {
					if (group.required && !selectedOpt[group.name]) {
						optionsOk = false;
					}
				});
				var inStock = product.in_stock && (!variation.item || variation.item.in_stock);
				if (variation.item && variation.item.price_formatted) {
					price.textContent = variation.item.price_formatted;
				} else {
					price.textContent = product.price_formatted || '';
				}
				if (!add) {
					return;
				}
				add.disabled = !inStock || !optionsOk || (needsVariation && !variation.id);
				if (!product.in_stock || (variation.item && !variation.item.in_stock)) {
					add.textContent = label('data-oos', 'Stokta yok');
				} else if (add.disabled) {
					add.textContent = label('data-select', 'Lütfen ürün seçeneklerini belirleyin');
				} else {
					add.textContent = label('data-add', 'Sepete Ekle');
				}
			}

			copy.addEventListener('click', function (event) {
				var choice = event.target.closest('.ms-qv__choice');
				if (!choice || choice.disabled) {
					return;
				}
				var groupEl = choice.closest('.ms-qv__group');
				var groupName = groupEl.getAttribute('data-group');
				var kind = groupEl.getAttribute('data-qv-kind');
				var value = choice.getAttribute('data-value') || '';
				groupEl.querySelectorAll('.ms-qv__choice').forEach(function (item) {
					item.classList.toggle('is-on', item === choice);
				});
				if (kind === 'variation') {
					selectedVar[groupName] = value;
				} else {
					selectedOpt[groupName] = value;
				}
				syncAdd();
			});

			if (add && qtyWrap) {
			qtyWrap.addEventListener('click', function (event) {
				var btn = event.target.closest('[data-qv-qty]');
				if (!btn) {
					return;
				}
				var next = (parseInt(qty.value, 10) || 1) + (parseInt(btn.getAttribute('data-qv-qty'), 10) || 0);
				qty.value = String(Math.max(1, next));
			});

			add.addEventListener('click', function () {
				if (add.disabled || typeof cartRequest !== 'function') {
					return;
				}
				var variation = currentVariation();
				if ((product.variation_groups || []).length && !variation.id) {
					if (typeof showToast === 'function') {
						showToast(label('data-select', 'Lütfen ürün seçeneklerini belirleyin'), 'danger');
					}
					return;
				}
				add.disabled = true;
				cartRequest('add', product.id_product, parseInt(qty.value, 10) || 1, variation.id, { options: selectedOpt }).done(function (data) {
					if (data && data.success) {
						close();
						return;
					}
					syncAdd();
				}).fail(function () {
					syncAdd();
				});
			});
			}

			syncAdd();
		}

		document.addEventListener('click', function (event) {
			var trigger = event.target.closest('[data-ms-quickview]');
			if (trigger) {
				event.preventDefault();
				lastTrigger = trigger;
				var id = parseInt(trigger.getAttribute('data-ms-quickview'), 10) || 0;
				if (id <= 0) {
					return;
				}
				var ticket = ++requestId;
				body.replaceChildren(el('p', 'ms-qv__status', '…'));
				open();
				fetch((window.baseDir || '/') + 'api/product.php?id=' + id, { headers: { Accept: 'application/json' } })
					.then(function (res) { return res.json(); })
					.then(function (data) {
						if (ticket !== requestId) {
							return;
						}
						if (!data || !data.success || !data.product) {
							body.replaceChildren(el('p', 'ms-qv__status', label('data-error', 'Bir hata oluştu')));
							return;
						}
						render(data.product);
					})
					.catch(function () {
						if (ticket !== requestId) {
							return;
						}
						body.replaceChildren(el('p', 'ms-qv__status', label('data-error', 'Bir hata oluştu')));
					});
				return;
			}
			if (event.target.closest('[data-ms-qv-close]')) {
				close();
			}
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && !root.hidden) {
				close();
			}
		});
	}

	function init() {
		initHero();
		initStickyHeader();
		initNav();
		initNavFit();
		initProductOptions();
		initRails();
		initTrending();
		initSearchFocus();
		initQuickView();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
