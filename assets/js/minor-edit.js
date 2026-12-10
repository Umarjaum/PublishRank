/* PublishRank: "Minor edit" tick in the block editor's post summary (published content only).
 * The tick travels with one save as the REST field publishrank_minor_edit and clears itself afterwards. */
(function (wp) {
	if (!wp || !wp.plugins || !wp.element || !wp.data || !wp.components) { return; }
	var pkg = wp.editor && wp.editor.PluginPostStatusInfo ? wp.editor : wp.editPost;
	if (!pkg || !pkg.PluginPostStatusInfo) { return; }
	var el = wp.element.createElement;
	var __ = (wp.i18n && wp.i18n.__) || function (s) { return s; };
	var FIELD = 'publishrank_minor_edit';

	function MinorEdit() {
		var st = wp.data.useSelect(function (select) {
			var ed = select('core/editor');
			return { status: ed.getCurrentPostAttribute('status'), on: !!ed.getEditedPostAttribute(FIELD) };
		}, []);
		if (st.status !== 'publish') { return null; }
		return el(pkg.PluginPostStatusInfo, { className: 'pr-minor-edit' },
			el(wp.components.CheckboxControl, {
				__nextHasNoMarginBottom: true,
				label: __('Minor edit: keep the “Last updated” date', 'publishrank'),
				help: __('For typo fixes. Applies to this save only.', 'publishrank'),
				checked: st.on,
				onChange: function (v) { var o = {}; o[FIELD] = !!v; wp.data.dispatch('core/editor').editPost(o); }
			}));
	}
	wp.plugins.registerPlugin('publishrank-minor-edit', { render: MinorEdit });
}(window.wp));
