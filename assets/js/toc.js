/* PublishRank table of contents (3.0): marks the section being read. No dependencies; the links work without it. */
(function () {
	'use strict';
	function setup(nav) {
		if (nav.dataset.prTocReady || !('IntersectionObserver' in window)) { return; }
		nav.dataset.prTocReady = '1';
		var links = Array.prototype.slice.call(nav.querySelectorAll('a[href^="#"]'));
		var map = {};
		var targets = [];
		links.forEach(function (a) {
			var el = document.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)));
			if (el) { map[el.id] = a; targets.push(el); }
		});
		if (!targets.length) { return; }
		var visible = {};
		function mark() {
			var current = null;
			targets.forEach(function (el) { if (visible[el.id] && !current) { current = el; } });
			if (!current) {
				// Nothing on screen: use the last heading above the viewport.
				targets.forEach(function (el) { if (el.getBoundingClientRect().top < 120) { current = el; } });
			}
			links.forEach(function (a) { a.removeAttribute('aria-current'); });
			if (current && map[current.id]) { map[current.id].setAttribute('aria-current', 'location'); }
		}
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) { visible[e.target.id] = e.isIntersecting; });
			mark();
		}, { rootMargin: '-96px 0px -55% 0px' });
		targets.forEach(function (el) { io.observe(el); });
	}
	function run() { Array.prototype.forEach.call(document.querySelectorAll('.publishrank-toc--highlight'), setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
}());
