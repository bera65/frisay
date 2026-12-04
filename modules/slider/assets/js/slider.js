/**
 * FShop Slider Module
 */
(function () {
	'use strict';

	function initSlider(root) {
		var track = root.querySelector('.fshop-slider__track');
		var slides = Array.prototype.slice.call(root.querySelectorAll('.fshop-slider__slide'));
		var prevBtn = root.querySelector('.fshop-slider__arrow--prev');
		var nextBtn = root.querySelector('.fshop-slider__arrow--next');
		var currentEl = root.querySelector('.fshop-slider__current');
		var timerProgress = root.querySelector('.fshop-slider__timer-progress');
		var dots = Array.prototype.slice.call(root.querySelectorAll('.fshop-slider__dot'));
		var type = root.getAttribute('data-slider-type') || 'hero';
		var perView = parseInt(root.getAttribute('data-slider-per-view') || '1', 10);
		var index = 0;
		var autoplayMs = type === 'hero' ? 6000 : 0;
		var frame = null;
		var startedAt = 0;
		var remainingMs = autoplayMs;
		var circumference = 119.38;

		if (!track || slides.length === 0 || root.getAttribute('data-slider-layout') === 'grid') {
			return;
		}

		function getPerView() {
			if (type !== 'promo') {
				return 1;
			}

			return window.innerWidth >= 768 ? perView : 1;
		}

		function maxIndex() {
			return Math.max(0, slides.length - getPerView());
		}

		function updateHero() {
			for (var i = 0; i < slides.length; i++) {
				slides[i].classList.toggle('is-active', i === index);
			}

			for (var d = 0; d < dots.length; d++) {
				dots[d].classList.toggle('is-active', d === index);
			}

			if (currentEl) {
				currentEl.textContent = String(index + 1);
			}
		}

		function setTimerProgress(ratio) {
			if (timerProgress) {
				timerProgress.style.strokeDashoffset = String(circumference * (1 - ratio));
			}
		}

		function updatePromo() {
			var gap = 16;
			var slideWidth = slides[0].offsetWidth + gap;
			track.style.transform = 'translateX(-' + (index * slideWidth) + 'px)';
		}

		function render() {
			if (type === 'promo') {
				updatePromo();
			} else {
				updateHero();
			}
		}

		function goTo(newIndex) {
			var previousIndex = index;
			var direction = newIndex >= slides.length ? 'next' : (newIndex < 0 ? 'prev' : (newIndex > previousIndex ? 'next' : 'prev'));
			var previousSlide = slides[previousIndex];

			root.setAttribute('data-transition-direction', direction);
			if (previousSlide && previousSlide !== slides[newIndex < 0 ? slides.length - 1 : (newIndex >= slides.length ? 0 : newIndex)]) {
				previousSlide.classList.remove('is-leaving', 'is-leaving--next', 'is-leaving--prev');
				previousSlide.classList.add('is-leaving', 'is-leaving--' + direction);
				window.setTimeout(function () {
					previousSlide.classList.remove('is-leaving', 'is-leaving--next', 'is-leaving--prev');
				}, 700);
			}

			index = newIndex;

			if (index < 0) {
				index = maxIndex();
			}

			if (index > maxIndex()) {
				index = 0;
			}

			render();
			resetAutoplay();
		}

		function next() {
			goTo(index + 1);
		}

		function prev() {
			goTo(index - 1);
		}

		function tick(now) {
			if (!startedAt) {
				startedAt = now;
			}
			var elapsed = now - startedAt;
			setTimerProgress(Math.max(0, remainingMs / autoplayMs));
			if (elapsed >= remainingMs) {
				frame = null;
				remainingMs = autoplayMs;
				startedAt = 0;
				next();
				startAutoplay();
				return;
			}
			setTimerProgress(Math.max(0, (remainingMs - elapsed) / autoplayMs));
			frame = window.requestAnimationFrame(tick);
		}

		function startAutoplay() {
			if (!autoplayMs || slides.length <= 1) {
				return;
			}

			if (frame !== null) {
				return;
			}
			startedAt = 0;
			frame = window.requestAnimationFrame(tick);
		}

		function stopAutoplay() {
			if (frame !== null) {
				window.cancelAnimationFrame(frame);
				frame = null;
				if (startedAt) {
					remainingMs = Math.max(0, remainingMs - (performance.now() - startedAt));
				}
				startedAt = 0;
			}
		}

		function resetAutoplay() {
			remainingMs = autoplayMs;
			startedAt = 0;
			setTimerProgress(1);
		}

		if (prevBtn) {
			prevBtn.addEventListener('click', function () {
				stopAutoplay();
				prev();
				startAutoplay();
			});
		}

		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				stopAutoplay();
				next();
				startAutoplay();
			});
		}

		for (var d = 0; d < dots.length; d++) {
			(function (dotIndex) {
				dots[dotIndex].addEventListener('click', function () {
					stopAutoplay();
					goTo(dotIndex);
					startAutoplay();
				});
			})(d);
		}

		root.addEventListener('mouseenter', stopAutoplay);
		root.addEventListener('mouseleave', startAutoplay);
		root.addEventListener('focusin', stopAutoplay);
		root.addEventListener('focusout', startAutoplay);

		window.addEventListener('resize', function () {
			if (index > maxIndex()) {
				index = maxIndex();
			}

			render();
		});

		render();
		setTimerProgress(1);
		startAutoplay();
	}

	document.addEventListener('DOMContentLoaded', function () {
		var sliders = document.querySelectorAll('.fshop-slider');

		for (var i = 0; i < sliders.length; i++) {
			initSlider(sliders[i]);
		}
	});
})();
