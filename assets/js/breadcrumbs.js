/* PublishRank breadcrumbs (3.0): the "scroll" phone behaviour. Opens the row on the current page and shows edge fades only where more can be swiped. No dependencies. */
(function () {
	'use strict';
	function setup(nav) {
		var list = nav.querySelector('.publishrank-breadcrumbs__list');
		if (!list || nav.dataset.prBcReady) { return; }
		nav.dataset.prBcReady = '1';
		var rtl = getComputedStyle(list).direction === 'rtl';
		function update() {
			var max = list.scrollWidth - list.clientWidth;
			var pos = Math.abs(list.scrollLeft);
			var start = pos > 2, end = pos < max - 2;
			nav.classList.toggle('can-left', max > 2 && (rtl ? end : start));
			nav.classList.toggle('can-right', max > 2 && (rtl ? start : end));
		}
		function toEnd() {
			var max = list.scrollWidth - list.clientWidth;
			if (max > 0) {
				// Bring the start of the current page into view, so its first words are readable.
				var cur = list.querySelector('.is-current');
				var target = cur ? Math.min(max, Math.max(0, (rtl ? list.scrollWidth - cur.offsetLeft - cur.offsetWidth : cur.offsetLeft) - 28)) : max;
				list.scrollLeft = rtl ? -target : target;
			}
			update();
		}
		list.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', toEnd, { passive: true });
		toEnd();
	}
	function run() { Array.prototype.forEach.call(document.querySelectorAll('.publishrank-breadcrumbs--m-scroll'), setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
}());
