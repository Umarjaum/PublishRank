/* PublishRank "How to use this screen" hints: one ? mark opens the steps, one × closes them for good. */
(function () {
	'use strict';
	var cfg = window.publishrankHowTo;
	function remember(id, closed) {
		if (!cfg || !window.fetch) { return; }
		var body = new URLSearchParams();
		body.append('action', cfg.action); body.append('nonce', cfg.nonce); body.append('id', id); body.append('closed', closed ? '1' : '');
		fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body }).catch(function () {});
	}
	function set(box, closed, save) {
		var mark = box.querySelector('.pr-howto__mark'), panel = box.querySelector('.pr-howto__panel');
		if (!mark || !panel) { return; }
		box.classList.toggle('is-closed', closed);
		panel.hidden = closed;
		mark.setAttribute('aria-expanded', closed ? 'false' : 'true');
		if (save) { remember(box.getAttribute('data-howto'), closed); }
	}
	document.addEventListener('click', function (e) {
		var t = e.target instanceof Element ? e.target : null;
		if (!t) { return; }
		var close = t.closest('.pr-howto__close');
		if (close) { var b = close.closest('.pr-howto'); set(b, true, true); var m = b.querySelector('.pr-howto__mark'); if (m) { m.focus(); } return; }
		var mark = t.closest('.pr-howto__mark');
		if (mark) { var box = mark.closest('.pr-howto'); set(box, !box.classList.contains('is-closed'), true); return; }
		var all = t.closest('[data-howto-reset]');
		if (all) { e.preventDefault(); remember('all', false); document.querySelectorAll('.pr-howto').forEach(function (b2) { set(b2, false, false); }); all.textContent = all.getAttribute('data-done') || all.textContent; }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		var box = document.activeElement && document.activeElement.closest ? document.activeElement.closest('.pr-howto') : null;
		if (box && !box.classList.contains('is-closed')) { set(box, true, true); var m = box.querySelector('.pr-howto__mark'); if (m) { m.focus(); } }
	});
})();
