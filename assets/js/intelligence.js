/* PublishRank Action Centre: confirmations, list filters and live site-audit progress. */
(function () {
	'use strict';
	var cfg = window.PRIntel || {};
	var t = cfg.i18n || {};

	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (f && f.getAttribute && f.getAttribute('data-pri-confirm') && !window.confirm(f.getAttribute('data-pri-confirm'))) {
			e.preventDefault();
		}
	});

	/* Filter a list of labels/fields as the user types. */
	document.querySelectorAll('[data-pri-filter]').forEach(function (input) {
		var scope = document.querySelector(input.getAttribute('data-pri-filter'));
		if (!scope) { return; }
		var sel = input.getAttribute('data-pri-item') || 'label';
		var none = document.querySelector('.pri-nomatch');
		input.addEventListener('input', function () {
			var q = input.value.trim().toLowerCase(), shown = 0;
			scope.querySelectorAll(sel).forEach(function (item) {
				var hit = !q || item.textContent.toLowerCase().indexOf(q) !== -1;
				item.hidden = !hit;
				if (hit) { shown++; }
			});
			scope.querySelectorAll('.prx-card').forEach(function (card) {
				card.hidden = !!q && !card.querySelector(sel + ':not([hidden])');
			});
			if (none && scope.classList.contains('pri-settings')) { none.hidden = shown > 0; }
		});
	});

	/* Keep the pillar choice in step with the ticked articles. */
	var picker = document.getElementById('pri-cposts'), pillar = document.getElementById('pri-cpillar');
	if (picker && pillar) {
		picker.addEventListener('change', function (e) {
			var box = e.target;
			if (!box || box.type !== 'checkbox') { return; }
			var opt = pillar.querySelector('option[value="' + box.value + '"]');
			if (box.checked && !opt) {
				opt = document.createElement('option'); opt.value = box.value;
				opt.textContent = box.parentNode.textContent.trim(); pillar.appendChild(opt);
			} else if (!box.checked && opt) {
				if (pillar.value === box.value) { pillar.value = '0'; }
				opt.remove();
			}
		});
	}

	/* Site audit: process batches while the page is open; the cron tick continues when it is closed. */
	var box = document.querySelector('[data-pri-crawl]');
	if (box && cfg.root) {
		var bar = box.querySelector('.pri-progress__bar'), fill = bar ? bar.querySelector('span') : null, text = box.querySelector('.pri-progress__text');
		var fails = 0;
		var step = function () {
			fetch(cfg.root + 'crawl/step', { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } })
				.then(function (r) { if (!r.ok) { throw new Error('http ' + r.status); } return r.json(); })
				.then(function (p) {
					fails = 0;
					var pct = p.total ? Math.round(p.done / p.total * 100) : 0;
					if (fill) { fill.style.width = pct + '%'; }
					if (bar) { bar.setAttribute('aria-valuenow', String(p.done)); bar.setAttribute('aria-valuemax', String(Math.max(1, p.total))); }
					if (p.finished) {
						if (text) { text.textContent = t.done; }
						window.setTimeout(function () { window.location.reload(); }, 900);
						return;
					}
					if (text) { text.textContent = String(t.crawling || '').replace('%1$d', p.done).replace('%2$d', p.total); }
					window.setTimeout(step, 700);
				})
				.catch(function () {
					fails++;
					if (fails < 4) { window.setTimeout(step, 4000); return; }
					if (text) { text.textContent = t.failed; }
				});
		};
		window.setTimeout(step, 600);
	}
})();
