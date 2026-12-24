/* PublishRank content blocks (3.0, editor): Table of contents and Key takeaways. Plain wp.element, no build step. */
(function (wp) {
	'use strict';
	if (!wp || !wp.blocks || !wp.blockEditor || !wp.element || !wp.components) { return; }
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	function strip(html) { var d = document.createElement('div'); d.innerHTML = html || ''; return (d.textContent || '').trim(); }

	/* ---------- Table of contents: the preview lists the headings currently in the editor. ---------- */
	function collect(blocks, out) {
		(blocks || []).forEach(function (b) {
			if (b.name === 'core/heading') {
				var text = strip(typeof b.attributes.content === 'string' ? b.attributes.content : String(b.attributes.content || ''));
				if (text) { out.push({ level: b.attributes.level || 2, text: text }); }
			}
			if (b.innerBlocks && b.innerBlocks.length) { collect(b.innerBlocks, out); }
		});
		return out;
	}

	function TocEdit(props) {
		var a = props.attributes;
		var set = props.setAttributes;
		var headings = wp.data.useSelect(function (select) {
			var store = select('core/block-editor');
			return collect(store && store.getBlocks ? store.getBlocks() : [], []);
		}, []);
		var max = a.maxLevel || 3;
		var shown = headings.filter(function (h) { return h.level >= 2 && h.level <= max; });
		var base = shown.reduce(function (m, h) { return Math.min(m, h.level); }, 6);
		var blockProps = be.useBlockProps({ className: 'publishrank-toc' + (a.numbered ? ' publishrank-toc--numbered' : '') });
		var inspector = el(be.InspectorControls, null,
			el(c.PanelBody, { title: __('Table of contents', 'publishrank'), initialOpen: true },
				el(c.TextControl, { label: __('Title', 'publishrank'), value: a.title, placeholder: __('In this article', 'publishrank'), onChange: function (v) { set({ title: v }); } }),
				el(c.SelectControl, { label: __('Include headings down to', 'publishrank'), value: String(max), options: [{ value: '2', label: 'H2' }, { value: '3', label: 'H3' }, { value: '4', label: 'H4' }], onChange: function (v) { set({ maxLevel: parseInt(v, 10) }); } }),
				el(c.ToggleControl, { label: __('Number the sections', 'publishrank'), checked: !!a.numbered, onChange: function (v) { set({ numbered: v }); } }),
				el(c.ToggleControl, { label: __('Readers can fold the list', 'publishrank'), checked: !!a.collapsible, onChange: function (v) { set({ collapsible: v }); } }),
				a.collapsible && el(c.ToggleControl, { label: __('Start folded', 'publishrank'), checked: !!a.collapsed, onChange: function (v) { set({ collapsed: v }); } }),
				el(c.ToggleControl, { label: __('Highlight the section being read', 'publishrank'), checked: a.highlight !== false, onChange: function (v) { set({ highlight: v }); } })
			)
		);
		var Tag = a.numbered ? 'ol' : 'ul';
		var body = shown.length >= 2 ?
			el(Tag, { className: 'publishrank-toc__list' }, shown.map(function (h, i) {
				return el('li', { key: i, style: { marginInlineStart: ((h.level - base) * 1.1) + 'rem' } }, el('a', { href: '#', onClick: function (e) { e.preventDefault(); } }, h.text));
			})) :
			el(c.Notice, { status: 'info', isDismissible: false }, __('Add at least two headings (H2 or deeper) to this page. The list then builds itself and stays up to date.', 'publishrank'));
		return el(Fragment, null, inspector,
			el('nav', blockProps,
				el('p', { className: 'publishrank-toc__title' }, a.title || __('In this article', 'publishrank')),
				body,
				el('small', { className: 'publishrank-cb-note' }, __('Preview — the published list is built from the final page, including headings added by other blocks.', 'publishrank'))));
	}

	wp.blocks.registerBlockType('publishrank/toc', {
		apiVersion: 3,
		title: __('Table of contents', 'publishrank'),
		edit: TocEdit,
		save: function () { return null; }
	});

	/* ---------- Key takeaways ---------- */
	function TakeawaysEdit(props) {
		var a = props.attributes;
		var set = props.setAttributes;
		var items = a.items && a.items.length ? a.items : [''];
		var blockProps = be.useBlockProps({ className: 'publishrank-takeaways publishrank-takeaways--editor publishrank-takeaways--' + (a.marker || 'check') });
		function update(i, v) { var next = items.slice(); next[i] = v; set({ items: next }); }
		function remove(i) { var next = items.slice(); next.splice(i, 1); set({ items: next }); }
		var inspector = el(be.InspectorControls, null,
			el(c.PanelBody, { title: __('Key takeaways', 'publishrank'), initialOpen: true },
				el(c.TextControl, { label: __('Title', 'publishrank'), value: a.title, placeholder: __('Key takeaways', 'publishrank'), onChange: function (v) { set({ title: v }); } }),
				el(c.SelectControl, { label: __('Marker', 'publishrank'), value: a.marker || 'check', options: [{ value: 'check', label: __('Check marks', 'publishrank') }, { value: 'dot', label: __('Dots', 'publishrank') }, { value: 'number', label: __('Numbers', 'publishrank') }], onChange: function (v) { set({ marker: v }); } }),
				el('p', { className: 'description' }, __('Keep it to three to five short points that match the article. This helps readers and makes the page easier to summarise.', 'publishrank'))
			)
		);
		var Tag = a.marker === 'number' ? 'ol' : 'ul';
		return el(Fragment, null, inspector,
			el('aside', blockProps,
				el('p', { className: 'publishrank-takeaways__title' }, a.title || __('Key takeaways', 'publishrank')),
				el(Tag, { className: 'publishrank-takeaways__list' }, items.map(function (item, i) {
					return el('li', { key: i },
						el('div', { className: 'publishrank-takeaways__row' },
							el(be.RichText, { tagName: 'span', value: item, allowedFormats: ['core/bold', 'core/italic', 'core/link'], placeholder: __('Write one key point…', 'publishrank'), onChange: function (v) { update(i, v); } }),
							items.length > 1 && el(c.Button, { icon: 'trash', size: 'small', isDestructive: true, label: __('Remove point', 'publishrank'), onClick: function () { remove(i); } })));
				})),
				items.length < 12 && el(c.Button, { variant: 'secondary', icon: 'plus-alt2', style: { marginTop: '.8rem' }, onClick: function () { set({ items: items.concat(['']) }); } }, __('Add point', 'publishrank'))));
	}

	wp.blocks.registerBlockType('publishrank/takeaways', {
		apiVersion: 3,
		title: __('Key takeaways', 'publishrank'),
		edit: TakeawaysEdit,
		save: function () { return null; }
	});
}(window.wp));
