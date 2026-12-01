(function () {
	'use strict';

	var slider = document.querySelector('.fp-hs');
	if (!slider) {
		return;
	}

	var slides = Array.prototype.slice.call(slider.querySelectorAll('.fp-hs__slide'));
	var dots = Array.prototype.slice.call(slider.querySelectorAll('.fp-hs__dot'));
	var prevBtn = slider.querySelector('.fp-hs__arrow--prev');
	var nextBtn = slider.querySelector('.fp-hs__arrow--next');

	if (slides.length < 2) {
		return;
	}

	var autoplay = slider.getAttribute('data-autoplay') === '1';
	var interval = parseInt(slider.getAttribute('data-interval'), 10) || 5000;
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var current = 0;
	var timer = null;
	var paused = false;

	function show(index) {
		current = (index + slides.length) % slides.length;

		slides.forEach(function (slide, i) {
			var active = i === current;
			slide.classList.toggle('is-active', active);
			slide.setAttribute('aria-hidden', active ? 'false' : 'true');
		});

		dots.forEach(function (dot, i) {
			var active = i === current;
			dot.classList.toggle('is-active', active);
			dot.setAttribute('aria-selected', active ? 'true' : 'false');
		});
	}

	function stop() {
		if (timer) {
			window.clearTimeout(timer);
			timer = null;
		}
	}

	function start() {
		stop();
		if (!autoplay || paused || reduceMotion) {
			return;
		}
		timer = window.setTimeout(function () {
			show(current + 1);
			start();
		}, interval);
	}

	function goTo(index) {
		show(index);
		start();
	}

	slider.classList.add('fp-hs--ready');
	show(0);
	start();

	if (prevBtn) {
		prevBtn.addEventListener('click', function () {
			goTo(current - 1);
		});
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', function () {
			goTo(current + 1);
		});
	}

	dots.forEach(function (dot) {
		dot.addEventListener('click', function () {
			var idx = parseInt(dot.getAttribute('data-slide-to'), 10);
			if (!isNaN(idx)) {
				goTo(idx);
			}
		});
	});

	slider.addEventListener('mouseenter', function () {
		paused = true;
		stop();
	});

	slider.addEventListener('mouseleave', function () {
		paused = false;
		start();
	});

	slider.addEventListener('focusin', function () {
		paused = true;
		stop();
	});

	slider.addEventListener('focusout', function () {
		paused = false;
		start();
	});

	// Touch swipe support for mobile.
	var startX = null;
	var startY = null;

	slider.addEventListener('touchstart', function (e) {
		if (!e.touches || !e.touches.length) {
			return;
		}
		startX = e.touches[0].clientX;
		startY = e.touches[0].clientY;
	}, { passive: true });

	slider.addEventListener('touchend', function (e) {
		if (null === startX || !e.changedTouches || !e.changedTouches.length) {
			return;
		}
		var dx = e.changedTouches[0].clientX - startX;
		var dy = e.changedTouches[0].clientY - startY;
		startX = null;
		startY = null;

		if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) {
			goTo(dx < 0 ? current + 1 : current - 1);
		}
	}, { passive: true });
})();
