/* PublishRank Site Navigation (3.2): groups, custom names, drag-and-drop order, nesting, custom links,
 * WordPress menu groups, address validation and a live JSON-LD preview. No dependencies. */
(function () {
	'use strict';
	var form = document.getElementById('prnav-form');
	if (!form) { return; }
	var C = window.prxNav || {};
	var T = C.i18n || {};
	var MAXD = typeof C.maxDepth === 'number' ? C.maxDepth : 2;
	var groupsWrap = document.getElementById('prnav-groups');
	var preview = document.getElementById('prnav-preview');
	var outline = document.getElementById('prnav-outline');
	var note = document.getElementById('prnav-preview-note');
	var noteDefault = note ? note.textContent : '';
	var schemaBox = document.getElementById('prnav-schema');
	var errorBox = document.getElementById('prnav-errors');
	var seq = 0;

	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function groups() { return $$('.prnav-group', groupsWrap); }
	function rows(group) { return $$('[data-nav-row]', group); }
	function depth(row) { return parseInt(row.getAttribute('data-depth'), 10) || 0; }
	function setDepth(row, d) {
		d = Math.max(0, Math.min(MAXD, d));
		row.setAttribute('data-depth', String(d));
		row.style.setProperty('--prnav-depth', String(d));
		var f = row.querySelector('[data-f="depth"]'); if (f) { f.value = String(d); }
	}
	function field(row, name) { return row.querySelector('[data-f="' + name + '"]'); }
	function val(row, name) { var f = field(row, name); return f ? String(f.value).trim() : ''; }

	/* Same rules as the server: full http(s) address or a path that starts with one "/". */
	function cleanUrl(raw) {
		raw = String(raw || '').trim();
		if (!raw) { return ''; }
		if (raw.charAt(0) === '/' && raw.charAt(1) !== '/') { raw = String(C.home || '/').replace(/\/+$/, '') + raw; }
		if (!/^https?:\/\/[^\s\/?#]+[^\s]*$/i.test(raw)) { return ''; }
		try { var u = new URL(raw); if (!u.hostname || (u.hostname !== 'localhost' && u.hostname.indexOf('.') === -1)) { return ''; } return u.href; } catch (e) { return ''; }
	}
	function urlKey(url) {
		try { var u = new URL(url); return u.hostname.replace(/^www\./, '').toLowerCase() + (u.port ? ':' + u.port : '') + u.pathname.replace(/\/+$/, '') + u.search; } catch (e) { return String(url).toLowerCase().replace(/\/+$/, ''); }
	}
	function rowUrl(row) { return row.getAttribute('data-type') === 'custom' ? cleanUrl(val(row, 'url')) : (row.getAttribute('data-url') || ''); }
	function rowName(row) { return val(row, 'label') || row.getAttribute('data-title') || ''; }

	/* A row can sit at most one level below the row before it. */
	function normalise(group) {
		var prev = -1;
		rows(group).forEach(function (r) { var d = Math.min(depth(r), prev + 1); setDepth(r, d); prev = d; });
	}
	function renumber() {
		groups().forEach(function (g) {
			var gid = g.getAttribute('data-group');
			rows(g).forEach(function (r, i) {
				$$('[name]', r).forEach(function (el) { el.name = el.name.replace(/^nav_groups\[[^\]]*\]\[items\]\[[^\]]*\]/, 'nav_groups[' + gid + '][items][' + i + ']'); });
			});
		});
	}

	function validate(group) {
		var seen = {}, bad = 0;
		rows(group).forEach(function (r) {
			var msg = '', custom = r.getAttribute('data-type') === 'custom', url = rowUrl(r);
			if (custom && !url) { msg = T.badUrl; }
			else if (custom && !val(r, 'label')) { msg = T.noName; }
			else if (url) { var k = urlKey(url); if (seen[k]) { msg = T.dupe; } else { seen[k] = true; } }
			var box = r.querySelector('[data-nav-error]');
			if (box) { box.textContent = msg || ''; box.hidden = !msg; }
			r.classList.toggle('has-error', !!msg);
			$$('input[type=url],input[type=text]', r).forEach(function (el) { if (msg) { el.setAttribute('aria-invalid', 'true'); } else { el.removeAttribute('aria-invalid'); } });
			if (msg) { bad++; }
		});
		return bad;
	}

	function groupState(group) {
		var source = group.querySelector('[data-nav-source]');
		var isMenu = source && source.value === 'menu';
		var menuSel = group.querySelector('[data-nav-menu]');
		var removed = group.querySelector('[data-nav-remove-group]');
		var items = [];
		if (isMenu) {
			var list = (C.menus || {})[menuSel ? menuSel.value : '0'] || [];
			items = list.map(function (m) { return { name: m.name, url: m.url, depth: m.depth, live: !!m.live, reason: m.reason || '' }; });
		} else {
			rows(group).forEach(function (r) {
				if (r.classList.contains('has-error')) { return; }
				items.push({ name: rowName(r), url: rowUrl(r), depth: depth(r), live: r.getAttribute('data-live') !== '0' && !!rowName(r) && !!rowUrl(r), reason: '' });
			});
		}
		var nameEl = group.querySelector('[data-nav-group-name]');
		var idEl = group.querySelector('input[type=hidden][name$="[id]"]');
		return { id: idEl ? idEl.value : '', name: (nameEl && nameEl.value.trim()) || T.groupName || 'Site navigation', isMenu: isMenu, menu: menuSel ? menuSel.value : '0', removed: !!(removed && removed.checked), items: items };
	}

	function tree(items) {
		var out = [], stack = [];
		items.forEach(function (it) {
			var d = it.depth;
			while (d > 0 && !stack[d - 1]) { d--; }
			stack.length = d;
			var el;
			if (d === 0) { el = { '@type': 'SiteNavigationElement', position: out.length + 1, name: it.name, url: it.url }; out.push(el); }
			else { el = { '@type': 'SiteNavigationElement', name: it.name, url: it.url }; var p = stack[d - 1]; (p.hasPart = p.hasPart || []).push(el); }
			stack[d] = el;
		});
		return out;
	}
	function slug(s) { return String(s).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40); }

	function drawOutline(states) {
		if (!outline) { return; }
		outline.textContent = '';
		states.forEach(function (st) {
			if (st.removed) { return; }
			var h = document.createElement('strong'); h.textContent = st.name; outline.appendChild(h);
			var ul = document.createElement('ul');
			st.items.forEach(function (it) {
				var li = document.createElement('li'); li.style.setProperty('--prnav-depth', String(it.depth));
				li.textContent = it.name || '—';
				if (!it.live) { li.className = 'is-out'; var s = document.createElement('small'); s.textContent = ' (' + (it.reason || T.leftOut) + ')'; li.appendChild(s); }
				ul.appendChild(li);
			});
			if (!st.items.length) { var e = document.createElement('li'); e.className = 'is-out'; e.textContent = st.isMenu ? (st.menu === '0' ? T.noMenu : T.menuEmpty) : '—'; ul.appendChild(e); }
			outline.appendChild(ul);
		});
	}

	function refresh() {
		var total = 0, states = [];
		groups().forEach(function (g) {
			normalise(g);
			var bad = validate(g); total += bad;
			var st = groupState(g); states.push(st);
			var count = g.querySelector('[data-nav-count]');
			var n = st.isMenu ? st.items.length : rows(g).length;
			if (count) { count.textContent = n + ' / ' + (C.max || 40); count.classList.toggle('is-bad', n > (C.max || 40)); }
			var empty = g.querySelector('[data-nav-empty]'); if (empty) { empty.hidden = rows(g).length > 0; }
			var head = g.querySelector('.prnav-cols-head'); if (head) { head.hidden = rows(g).length === 0; }
			g.classList.toggle('is-removed', st.removed);
			rows(g).forEach(function (r, i, all) {
				var up = r.querySelector('[data-nav-act="up"]'), dn = r.querySelector('[data-nav-act="down"]'), inn = r.querySelector('[data-nav-act="in"]'), out = r.querySelector('[data-nav-act="out"]');
				if (up) { up.disabled = i === 0; } if (dn) { dn.disabled = i === all.length - 1; }
				if (inn) { inn.disabled = i === 0 || depth(r) >= MAXD || depth(r) > depth(all[i - 1]); }
				if (out) { out.disabled = depth(r) === 0; }
				var hint = r.querySelector('[data-nav-title-hint]'); if (hint) { hint.hidden = !val(r, 'label'); }
			});
			// Menu view
			var list = g.querySelector('[data-nav-menu-list]');
			if (list) {
				list.textContent = '';
				if (st.isMenu) { st.items.forEach(function (it) { var li = document.createElement('li'); li.style.setProperty('--prnav-depth', String(it.depth)); var b = document.createElement('strong'); b.textContent = it.name || '—'; li.appendChild(b); var c = document.createElement('code'); c.textContent = it.url; li.appendChild(document.createTextNode(' ')); li.appendChild(c); if (!it.live) { li.className = 'is-out'; var s = document.createElement('small'); s.textContent = ' ' + (it.reason || T.leftOut); li.appendChild(s); } list.appendChild(li); }); }
			}
		});
		var addGroup = document.getElementById('prnav-add-group'); if (addGroup) { addGroup.disabled = groups().length >= (C.maxGroups || 6); }
		// JSON-LD
		var nodes = [], first = true;
		states.forEach(function (st) {
			if (st.removed) { return; }
			var live = st.items.filter(function (it) { return it.live; });
			var isFirst = first; first = false;
			if (!live.length) { return; }
			var t = tree(live);
			var id = st.id || (isFirst ? 'main' : slug(st.name) || 'group');
			nodes.push({ '@type': 'ItemList', '@id': String(C.home || '/') + '#site-navigation' + (isFirst || id === 'main' ? '' : '-' + id), name: st.name, numberOfItems: t.length, itemListElement: t });
		});
		var on = !schemaBox || schemaBox.checked;
		if (preview) { preview.textContent = on && nodes.length ? JSON.stringify(nodes, null, 4) : ''; preview.hidden = !(on && nodes.length); }
		if (note) { note.textContent = !on ? T.off : (nodes.length ? noteDefault : T.empty); }
		drawOutline(states);
		if (errorBox) { errorBox.hidden = total === 0; errorBox.textContent = total ? T.fix : ''; }
		return total;
	}

	/* ---------- adding ---------- */
	function fromTemplate(id, g, i) {
		var tpl = document.getElementById(id); if (!tpl) { return null; }
		var html = tpl.innerHTML.replace(/__G__/g, g).replace(/__I__/g, i);
		var box = document.createElement('div'); box.innerHTML = html.trim();
		return box.firstElementChild;
	}
	function addError(group, msg) { var e = group.querySelector('[data-nav-add-error]'); if (e) { e.textContent = msg || ''; e.hidden = !msg; } }
	function addRow(group, kind) {
		addError(group, '');
		if (rows(group).length >= (C.max || 40)) { addError(group, T.full); return; }
		var gid = group.getAttribute('data-group'), idx = 'n' + (++seq);
		var row;
		if (kind === 'page') {
			var sel = group.querySelector('.prnav-page-select'); var id = sel ? sel.value : '0';
			var info = (C.pages || {})[id];
			if (!info) { addError(group, T.pickPage); if (sel) { sel.focus(); } return; }
			if (rows(group).some(function (r) { return urlKey(rowUrl(r)) === urlKey(info.url); })) { addError(group, T.dupe); return; }
			row = fromTemplate('prnav-tpl-row-page', gid, idx); if (!row) { return; }
			field(row, 'id').value = id; row.setAttribute('data-title', info.title); row.setAttribute('data-url', info.url); row.setAttribute('data-live', info.live ? '1' : '0');
			field(row, 'label').placeholder = info.title;
			var hint = row.querySelector('[data-nav-title-hint]'); if (hint) { hint.textContent = info.title; }
			var a = row.querySelector('[data-nav-link]'); if (a) { a.href = info.url; var c = a.querySelector('code'); if (c) { try { c.textContent = new URL(info.url).pathname; } catch (e) { c.textContent = info.url; } } }
			sel.value = '0';
		} else {
			var l = group.querySelector('[data-nav-new-label]'), u = group.querySelector('[data-nav-new-url]');
			var name = l ? l.value.trim() : '', url = cleanUrl(u ? u.value : '');
			if (!url) { addError(group, T.badUrl); if (u) { u.focus(); } return; }
			if (!name) { addError(group, T.noName); if (l) { l.focus(); } return; }
			if (rows(group).some(function (r) { return urlKey(rowUrl(r)) === urlKey(url); })) { addError(group, T.dupe); return; }
			row = fromTemplate('prnav-tpl-row-custom', gid, idx); if (!row) { return; }
			field(row, 'label').value = name; field(row, 'url').value = url;
			l.value = ''; u.value = '';
		}
		group.querySelector('[data-nav-list]').appendChild(row);
		renumber(); refresh();
		var f = field(row, 'label'); if (f) { f.focus(); }
	}

	/* ---------- moving ---------- */
	function block(row) { // the row plus the rows nested under it
		var out = [row], d = depth(row), n = row.nextElementSibling;
		while (n && n.hasAttribute('data-nav-row') && depth(n) > d) { out.push(n); n = n.nextElementSibling; }
		return out;
	}
	function move(row, dir) {
		var list = row.parentNode, b = block(row);
		if (dir < 0) {
			var prev = row.previousElementSibling; if (!prev) { return; }
			// jump over the previous sibling block
			var target = prev; while (target && depth(target) > depth(row) && target.previousElementSibling) { target = target.previousElementSibling; }
			b.forEach(function (r) { list.insertBefore(r, target); });
		} else {
			var after = b[b.length - 1].nextElementSibling; if (!after) { return; }
			var nb = block(after), ref = nb[nb.length - 1].nextElementSibling;
			b.forEach(function (r) { list.insertBefore(r, ref); });
		}
	}
	function shift(row, delta) {
		var b = block(row), base = depth(row);
		if (delta > 0) { var prev = row.previousElementSibling; if (!prev || base > depth(prev) || base >= MAXD) { return; } }
		if (delta < 0 && base === 0) { return; }
		b.forEach(function (r) { setDepth(r, depth(r) + delta); });
	}

	form.addEventListener('click', function (e) {
		var t = e.target instanceof Element ? e.target : null; if (!t) { return; }
		var add = t.closest('[data-nav-add]');
		if (add) { addRow(add.closest('.prnav-group'), add.getAttribute('data-nav-add')); return; }
		var act = t.closest('[data-nav-act]');
		if (act) {
			var row = act.closest('[data-nav-row]'), a = act.getAttribute('data-nav-act');
			if (a === 'up') { move(row, -1); } else if (a === 'down') { move(row, 1); } else if (a === 'in') { shift(row, 1); } else if (a === 'out') { shift(row, -1); }
			else if (a === 'remove') { var next = row.nextElementSibling || row.previousElementSibling; var d0 = depth(row); block(row).slice(1).forEach(function (r) { setDepth(r, depth(r) - 1); }); row.remove(); void d0; renumber(); refresh(); if (next) { var nf = field(next, 'label'); if (nf) { nf.focus(); } } return; }
			renumber(); refresh();
			var again = row.querySelector('[data-nav-act="' + a + '"]'); if (again && !again.disabled) { again.focus(); }
			return;
		}
		if (t.closest('#prnav-add-group')) {
			if (groups().length >= (C.maxGroups || 6)) { return; }
			var g = fromTemplate('prnav-tpl-group', 'g' + (++seq), '0'); if (!g) { return; }
			groupsWrap.appendChild(g); refresh();
			var n = g.querySelector('[data-nav-group-name]'); if (n) { n.focus(); }
		}
	});

	form.addEventListener('change', function (e) {
		var t = e.target;
		if (t && t.matches && t.matches('[data-nav-source]')) {
			var g = t.closest('.prnav-group'), menu = t.value === 'menu';
			g.querySelector('[data-nav-menu-wrap]').hidden = !menu;
			g.querySelector('[data-nav-menu-view]').hidden = !menu;
			g.querySelector('[data-nav-custom-view]').hidden = menu;
		}
		refresh();
	});
	form.addEventListener('input', function () { refresh(); });
	form.addEventListener('keydown', function (e) {
		// Enter in the "add" boxes adds the item instead of saving the whole form.
		var t = e.target;
		if (e.key === 'Enter' && t && t.matches && t.matches('[data-nav-new-label],[data-nav-new-url]')) { e.preventDefault(); addRow(t.closest('.prnav-group'), 'custom'); }
	});

	/* ---------- drag and drop (mouse); touch and keyboard users have the arrow buttons ---------- */
	var dragging = null, startX = 0, startDepth = 0;
	form.addEventListener('dragstart', function (e) {
		var h = e.target instanceof Element ? e.target.closest('.prnav-handle') : null; if (!h) { return; }
		dragging = h.closest('[data-nav-row]'); startX = e.clientX; startDepth = depth(dragging);
		dragging.classList.add('is-dragging');
		if (e.dataTransfer) { e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', 'prnav'); e.dataTransfer.setDragImage(dragging, 12, 12); } catch (err) {} }
	});
	form.addEventListener('dragover', function (e) {
		if (!dragging) { return; }
		var over = e.target instanceof Element ? e.target.closest('[data-nav-row]') : null;
		var list = dragging.parentNode;
		if (over && over !== dragging && over.parentNode === list && block(dragging).indexOf(over) === -1) {
			e.preventDefault();
			var r = over.getBoundingClientRect(), before = e.clientY < r.top + r.height / 2, b = block(dragging);
			var ref = before ? over : block(over).slice(-1)[0].nextElementSibling;
			b.forEach(function (x) { list.insertBefore(x, ref); });
		} else if (over) { e.preventDefault(); }
		// Dragging sideways nests the row (40px per level).
		var want = Math.max(0, Math.min(MAXD, startDepth + Math.round((e.clientX - startX) / 40) * (document.documentElement.dir === 'rtl' ? -1 : 1)));
		if (want !== depth(dragging)) { var diff = want - depth(dragging); block(dragging).forEach(function (x) { setDepth(x, depth(x) + diff); }); }
	});
	function endDrag() { if (!dragging) { return; } dragging.classList.remove('is-dragging'); dragging = null; renumber(); refresh(); }
	form.addEventListener('drop', function (e) { if (dragging) { e.preventDefault(); } endDrag(); });
	form.addEventListener('dragend', endDrag);

	form.addEventListener('submit', function (e) {
		renumber();
		var submitter = e.submitter;
		if (submitter && submitter.name === 'nav_import') { return; }
		if (refresh() > 0) {
			e.preventDefault();
			var first = form.querySelector('.prnav-row.has-error input:not([type=hidden])'); if (first) { first.focus(); }
		}
	});

	groups().forEach(function (g) { rows(g).forEach(function (r) { setDepth(r, depth(r)); }); });
	refresh();
})();
