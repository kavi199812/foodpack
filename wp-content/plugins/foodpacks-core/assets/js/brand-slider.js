(function () {
	'use strict';

	function setupBrandMarquee(section) {
		var viewport = section.querySelector('.fp-bs__viewport');
		var track = section.querySelector('.fp-bs__track');
		var primary = section.querySelector('.fp-bs__group[data-fp-bs-primary="1"]');
		if (!viewport || !track || !primary) {
			return;
		}

		// Clean previous clones if re-run on resize.
		track.querySelectorAll('.fp-bs__group[aria-hidden="true"]').forEach(function (el) {
			el.remove();
		});

		// Ensure one half of the marquee is at least as wide as the viewport so the -50% loop never shows a gap.
		var vpWidth = viewport.getBoundingClientRect().width || window.innerWidth;
		var baseCount = parseInt(primary.dataset.fpBaseCount || '', 10);
		if (!baseCount || baseCount < 1) {
			baseCount = primary.children.length;
			primary.dataset.fpBaseCount = String(baseCount);
		} else {
			while (primary.children.length > baseCount) {
				primary.lastElementChild.remove();
			}
		}
		var baseItems = Array.prototype.slice.call(primary.children);
		if (baseItems.length === 0) {
			return;
		}

		while (primary.getBoundingClientRect().width < vpWidth && primary.children.length < 48) {
			baseItems.forEach(function (item) {
				primary.appendChild(item.cloneNode(true));
			});
		}

		var clone = primary.cloneNode(true);
		clone.removeAttribute('data-fp-bs-primary');
		clone.setAttribute('aria-hidden', 'true');
		track.appendChild(clone);
	}

	function initAll() {
		document.querySelectorAll('.fp-bs').forEach(setupBrandMarquee);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}

	var resizeTimer = null;
	window.addEventListener('resize', function () {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(initAll, 220);
	});
})();
