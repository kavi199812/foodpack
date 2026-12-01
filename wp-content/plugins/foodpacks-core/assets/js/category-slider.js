(function () {
	'use strict';

	var boxes = Array.prototype.slice.call(document.querySelectorAll('.fp-cs'));
	if (!boxes.length) {
		return;
	}

	boxes.forEach(function (box) {
		var viewport = box.querySelector('.fp-cs__viewport');
		var prevBtn = box.querySelector('.fp-cs__arrow--prev');
		var nextBtn = box.querySelector('.fp-cs__arrow--next');

		if (!viewport) {
			return;
		}

		var autoplay = box.getAttribute('data-autoplay') === '1';
		var interval = parseInt(box.getAttribute('data-interval'), 10) || 4000;
		var timer = null;
		var paused = false;

		function updateState() {
			var maxScroll = viewport.scrollWidth - viewport.clientWidth;
			var scrollable = maxScroll > 6;
			box.classList.toggle('is-scrollable', scrollable);

			if (prevBtn) {
				prevBtn.classList.toggle('is-disabled', !scrollable || viewport.scrollLeft <= 4);
			}
			if (nextBtn) {
				nextBtn.classList.toggle('is-disabled', !scrollable || viewport.scrollLeft >= maxScroll - 4);
			}
		}

		function stepSize() {
			var item = viewport.querySelector('.fp-cs__item');
			if (!item) {
				return viewport.clientWidth * 0.75;
			}
			var itemW = item.getBoundingClientRect().width;
			var visible = Math.max(1, Math.floor(viewport.clientWidth / itemW));
			return Math.max(itemW, Math.min(viewport.clientWidth * 0.85, visible * itemW));
		}

		function scrollByDir(dir) {
			var maxScroll = viewport.scrollWidth - viewport.clientWidth;
			if (maxScroll <= 6) {
				return;
			}
			if (dir > 0 && viewport.scrollLeft >= maxScroll - 6) {
				viewport.scrollTo({ left: 0, behavior: 'smooth' });
			} else if (dir < 0 && viewport.scrollLeft <= 6) {
				viewport.scrollTo({ left: maxScroll, behavior: 'smooth' });
			} else {
				viewport.scrollBy({ left: dir * stepSize(), behavior: 'smooth' });
			}
		}

		function stopAuto() {
			if (timer) {
				window.clearTimeout(timer);
				timer = null;
			}
		}

		function startAuto() {
			stopAuto();
			if (!autoplay || paused || !box.classList.contains('is-scrollable')) {
				return;
			}
			timer = window.setTimeout(function () {
				scrollByDir(1);
				startAuto();
			}, interval);
		}

		updateState();
		startAuto();

		viewport.addEventListener('scroll', updateState, { passive: true });
		window.addEventListener('resize', function () {
			updateState();
			startAuto();
		});

		if (prevBtn) {
			prevBtn.addEventListener('click', function () {
				scrollByDir(-1);
				startAuto();
			});
		}

		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				scrollByDir(1);
				startAuto();
			});
		}

		box.addEventListener('mouseenter', function () {
			paused = true;
			stopAuto();
		});
		box.addEventListener('mouseleave', function () {
			paused = false;
			startAuto();
		});

		// Mouse drag support on desktop.
		var isDown = false;
		var dragStartX = 0;
		var dragStartLeft = 0;
		var moved = false;

		viewport.addEventListener('mousedown', function (e) {
			if (e.button !== 0 || viewport.scrollWidth <= viewport.clientWidth + 6) {
				return;
			}
			isDown = true;
			moved = false;
			dragStartX = e.pageX;
			dragStartLeft = viewport.scrollLeft;
			viewport.classList.add('is-dragging');
		});

		window.addEventListener('mousemove', function (e) {
			if (!isDown) {
				return;
			}
			var dx = e.pageX - dragStartX;
			if (Math.abs(dx) > 5) {
				moved = true;
			}
			viewport.scrollLeft = dragStartLeft - dx;
		});

		window.addEventListener('mouseup', function () {
			if (!isDown) {
				return;
			}
			isDown = false;
			viewport.classList.remove('is-dragging');
		});

		viewport.addEventListener('click', function (e) {
			if (moved) {
				e.preventDefault();
				moved = false;
			}
		});
	});
})();
