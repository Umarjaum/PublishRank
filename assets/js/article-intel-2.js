/* PublishRank Article Intelligence 2.0 — deep content analysis panel (block editor and Classic Editor).
 * Reads the text currently in the editor (unsaved edits included), sends it to the site's own REST API and
 * renders findings with the evidence for each one. Nothing is written into the article by this script. */
(function () {
	'use strict';
	var cfg = window.publishrankIntel2 || {};
	var t = cfg.i18n || {};
	var busy = false, ran = false, last = null;

	function el(tag, cls, text) {
		var n = document.createElement(tag);
		if (cls) { n.className = cls; }
		if (text !== undefined && text !== null) { n.textContent = String(text); }
		return n;
	}
	function fmt(s) {
		var args = Array.prototype.slice.call(arguments, 1), i = 0;
		return String(s || '').replace(/%(\d+\$)?[ds]/g, function (m, pos) {
			var v = pos ? args[parseInt(pos, 10) - 1] : args[i++];
			return v === undefined ? '' : v;
		});
	}
	function root() { return document.getElementById('pr-ai2'); }
	function body() { return document.getElementById('pr-ai2-body'); }
	function status(msg, bad) {
		var s = document.getElementById('pr-ai2-status');
		if (s) { s.textContent = msg || ''; s.className = 'pr-ai2__status' + (bad ? ' is-bad' : ''); }
	}

	/* The text now in the editor, whichever editor is in use. */
	function current() {
		var out = { title: '', content: '', keyphrase: '' };
		try {
			var ed = window.wp && wp.data && wp.data.select && wp.data.select('core/editor');
			if (ed && ed.getEditedPostContent && document.body.classList.contains('block-editor-page')) {
				out.content = ed.getEditedPostContent() || '';
				out.title = ed.getEditedPostAttribute('title') || '';
				var meta = ed.getEditedPostAttribute('meta') || {};
				out.keyphrase = meta[cfg.kpField] || '';
			}
		} catch (e) { /* fall through to the classic fields */ }
		if (!out.content) {
			var mce = window.tinymce && window.tinymce.get && window.tinymce.get('content');
			var ta = document.getElementById('content');
			out.content = mce && !mce.isHidden() ? mce.getContent() : (ta ? ta.value : '');
		}
		if (!out.title) { var ti = document.getElementById('title'); out.title = ti ? ti.value : ''; }
		if (!out.keyphrase) {
			var kp = document.querySelector('[name="publishrank_seo_focus_keyword"], [name="' + cfg.kpField + '"], #publishrank_seo_focus_keyword');
			out.keyphrase = kp ? kp.value : '';
		}
		return out;
	}

	function run() {
		if (busy || !window.wp || !wp.apiFetch) { return; }
		var data = current();
		if (!String(data.content).replace(/<[^>]+>/g, '').trim()) { status(t.empty, false); return; }
		busy = true; ran = true;
		status(t.running);
		var r = root(); if (r) { r.setAttribute('aria-busy', 'true'); }
		wp.apiFetch({ path: '/publishrank/v1/intel/article', method: 'POST', data: { post_id: cfg.postId || 0, title: data.title, content: data.content, keyphrase: data.keyphrase } })
			.then(function (res) { last = res; render(res); status(''); })
			.catch(function (err) {
				var code = err && err.data && err.data.status;
				status(code === 403 || code === 401 ? t.forbidden : t.failed, true);
			})
			.then(function () { busy = false; var r2 = root(); if (r2) { r2.setAttribute('aria-busy', 'false'); } });
	}

	function finding(f) {
		var d = el('details', 'pr-ai2__finding is-' + f.severity);
		var s = el('summary');
		s.appendChild(el('span', 'pr-ai2__sev is-' + f.severity, (t.severity || {})[f.severity] || f.severity));
		s.appendChild(el('span', 'pr-ai2__title', f.title));
		d.appendChild(s);
		var inner = el('div', 'pr-ai2__inner');
		inner.appendChild(el('h4', '', t.why));
		inner.appendChild(el('p', '', f.why));
		if (f.evidence && f.evidence.length) {
			inner.appendChild(el('h4', '', t.found));
			var ul = el('ul', 'pr-ai2__evidence');
			f.evidence.forEach(function (e) { ul.appendChild(el('li', '', e)); });
			inner.appendChild(ul);
		}
		if (f.fix) { inner.appendChild(el('h4', '', t.fix)); inner.appendChild(el('p', '', f.fix)); }
		d.appendChild(inner);
		return d;
	}

	function section(title, open) {
		var d = el('details', 'pr-ai2__section');
		if (open) { d.open = true; }
		d.appendChild(el('summary', '', title));
		var inner = el('div', 'pr-ai2__inner');
		d.appendChild(inner);
		return { node: d, inner: inner };
	}

	function copy(text, btn) {
		function ok() { var o = btn.textContent; btn.textContent = t.copied; setTimeout(function () { btn.textContent = o; }, 1500); }
		if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(ok, function () { fallback(); }); } else { fallback(); }
		function fallback() {
			var ta = document.createElement('textarea'); ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
			document.body.appendChild(ta); ta.select();
			try { document.execCommand('copy'); ok(); } catch (e) { /* nothing else to try */ }
			document.body.removeChild(ta);
		}
	}

	function briefText(b) {
		var lines = [t.brief + ': ' + (b.working_title || ''), t.topic + ': ' + (b.topic || '')];
		if (b.entities && b.entities.length) { lines.push(t.entities + ': ' + b.entities.join(', ')); }
		lines.push('', t.outline + ':');
		(b.outline || []).forEach(function (o) { lines.push(new Array(Math.max(1, o.level - 1)).join('  ') + '- ' + o.heading + ' (' + o.words + ' ' + t.words + ')'); });
		lines.push('', t.questions + ':');
		(b.questions || []).forEach(function (q) { lines.push('- ' + q); });
		if (b.headings && b.headings.length) { lines.push('', t.headings + ':'); b.headings.forEach(function (h) { lines.push('- ' + h.heading + ' — ' + h.why); }); }
		return lines.join('\n');
	}

	function render(res) {
		var b = body(); if (!b) { return; }
		while (b.firstChild) { b.removeChild(b.firstChild); }
		var st = res.stats || {};
		var sum = el('p', 'pr-ai2__summary', (st.high || st.medium || st.low) ? fmt(t.summary, st.high || 0, st.medium || 0, st.low || 0) : t.clean);
		sum.appendChild(el('span', 'pr-ai2__count', ' · ' + (st.words || 0) + ' ' + t.words));
		b.appendChild(sum);

		var groups = {};
		(res.findings || []).forEach(function (f) { (groups[f.group] = groups[f.group] || []).push(f); });
		['coverage', 'entities', 'quality', 'media'].forEach(function (g) {
			if (!groups[g]) { return; }
			var s = section(((t.groups || {})[g] || g) + ' (' + groups[g].length + ')', groups[g].some(function (f) { return f.severity === 'high'; }));
			groups[g].forEach(function (f) { s.inner.appendChild(finding(f)); });
			b.appendChild(s.node);
		});

		var ents = section(t.entities + (res.entities && res.entities.length ? ' (' + res.entities.length + ')' : ''), false);
		if (res.latin === false) {
			ents.inner.appendChild(el('p', 'description', t.nonLatin));
		} else if (res.entities && res.entities.length) {
			var chips = el('ul', 'pr-ai2__chips');
			res.entities.forEach(function (e) { var li = el('li', e.in_title ? 'is-title' : '', e.name); li.appendChild(el('span', '', ' ×' + e.count)); chips.appendChild(li); });
			ents.inner.appendChild(chips);
			ents.inner.appendChild(el('p', 'description', t.entNote));
		}
		if (ents.inner.firstChild) { b.appendChild(ents.node); }

		var br = res.brief || {};
		var bs = section(t.brief, false);
		bs.inner.appendChild(el('p', '', t.topic + ': ' + (br.topic || '—')));
		bs.inner.appendChild(el('h4', '', t.outline));
		if (br.outline && br.outline.length) {
			var ol = el('ul', 'pr-ai2__outline');
			br.outline.forEach(function (o) { var li = el('li', 'is-h' + o.level, o.heading); li.appendChild(el('span', '', ' ' + o.words + ' ' + t.words)); ol.appendChild(li); });
			bs.inner.appendChild(ol);
		} else { bs.inner.appendChild(el('p', 'description', t.noOutline)); }
		if (br.headings && br.headings.length) {
			bs.inner.appendChild(el('h4', '', t.headings));
			var hl = el('ul', 'pr-ai2__evidence');
			br.headings.forEach(function (h) { var li = el('li'); li.appendChild(el('strong', '', h.heading)); li.appendChild(el('span', '', ' — ' + h.why)); hl.appendChild(li); });
			bs.inner.appendChild(hl);
		}
		if (br.questions && br.questions.length) {
			bs.inner.appendChild(el('h4', '', t.questions));
			var ql = el('ul', 'pr-ai2__evidence');
			br.questions.forEach(function (q) { ql.appendChild(el('li', '', q)); });
			bs.inner.appendChild(ql);
		}
		var cb = el('button', 'button button-small', t.copyBrief); cb.type = 'button';
		cb.addEventListener('click', function () { copy(briefText(br), cb); });
		bs.inner.appendChild(cb);
		b.appendChild(bs.node);

		var list = res.checklist || [], done = {};
		(res.checklist_done || []).forEach(function (id) { done[id] = true; });
		var cs = section(t.checklist, false);
		var prog = el('p', 'pr-ai2__progress');
		var ul2 = el('ul', 'pr-ai2__checklist');
		function update(save) {
			var n = 0, ids = [];
			ul2.querySelectorAll('input').forEach(function (i) { if (i.checked) { n++; ids.push(i.value); } });
			prog.textContent = fmt(t.progress, n, list.length) + (cfg.postId ? '' : ' — ' + t.saveFirst);
			if (save && cfg.postId) { wp.apiFetch({ path: '/publishrank/v1/intel/checklist', method: 'POST', data: { post_id: cfg.postId, done: ids } }).catch(function () { status(t.failed, true); }); }
		}
		list.forEach(function (item, i) {
			var li = el('li'), id = 'pr-ai2-c' + i, box = document.createElement('input');
			box.type = 'checkbox'; box.id = id; box.value = item.id; box.checked = !!done[item.id];
			box.addEventListener('change', function () { update(true); });
			var lab = el('label', '', item.text); lab.setAttribute('for', id);
			li.appendChild(box); li.appendChild(lab); ul2.appendChild(li);
		});
		cs.inner.appendChild(prog); cs.inner.appendChild(ul2);
		b.appendChild(cs.node);
		update(false);

		var rs = section(t.related, false), rel = res.related_articles || [];
		if (!rel.length) { rs.inner.appendChild(el('p', 'description', t.relNone)); }
		else {
			var rl = el('ul', 'pr-ai2__related');
			rel.forEach(function (r) {
				var li = el('li');
				var a = el('a', '', r.title); a.href = r.url; a.target = '_blank'; a.rel = 'noopener';
				li.appendChild(a);
				li.appendChild(el('span', 'pr-ai2__tag ' + (r.linked ? 'is-ok' : 'is-todo'), r.linked ? t.linked : t.notLinked));
				li.appendChild(el('span', 'pr-ai2__shared', t.shares + ' ' + r.shared.join(', ')));
				if (!r.linked) { var cbtn = el('button', 'button button-small', t.copyLink); cbtn.type = 'button'; cbtn.addEventListener('click', function () { copy(r.url, cbtn); }); li.appendChild(cbtn); }
				rl.appendChild(li);
			});
			rs.inner.appendChild(rl);
		}
		b.appendChild(rs.node);

		if (cfg.postId) {
			var ss = section(t.snippet, false);
			var lb = el('button', 'button button-small', t.snipLoad); lb.type = 'button';
			lb.addEventListener('click', function () {
				lb.disabled = true;
				wp.apiFetch({ path: '/publishrank/v1/intel/snippet?post_id=' + cfg.postId }).then(function (s) {
					lb.remove();
					(s.findings || []).forEach(function (f) { ss.inner.appendChild(el('p', 'pr-ai2__note', f.text)); });
					if (!s.has_data) { ss.inner.appendChild(el('p', 'description', t.snipNoData)); }
					else {
						ss.inner.appendChild(el('h4', '', t.snipTop));
						var ql2 = el('ul', 'pr-ai2__evidence');
						s.queries.slice(0, 8).forEach(function (q) { ql2.appendChild(el('li', '', q.query + ' — ' + q.impressions + ' ' + t.impr)); });
						ss.inner.appendChild(ql2);
					}
					var a = el('a', 'button button-small', t.snipOpen); a.href = s.studio_url; a.target = '_blank'; a.rel = 'noopener';
					ss.inner.appendChild(a);
				}).catch(function () { lb.disabled = false; status(t.failed, true); });
			});
			ss.inner.appendChild(lb);
			b.appendChild(ss.node);
		}
	}

	document.addEventListener('click', function (e) {
		var btn = e.target && e.target.closest ? e.target.closest('#pr-ai2-run') : null;
		if (btn) { e.preventDefault(); run(); }
	});
	/* Run once, the first time the panel is actually shown (it lives in a hidden host until the SEO panel opens). */
	function watch() {
		var r = root();
		if (!r || !('IntersectionObserver' in window)) { return; }
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { if (en.isIntersecting && !ran) { run(); } });
		});
		io.observe(r);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', watch); } else { watch(); }
	window.PublishRankIntel2 = { run: run, last: function () { return last; } };
})();
