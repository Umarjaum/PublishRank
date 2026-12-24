/* PublishRank admin navigation: collapsible task groups and uniform tool icons (no coloured tiles). */
(function () {
	'use strict';

	function pageSlug(link) {
		try {
			var url = new URL(link.href, window.location.origin);
			// Screens that are post-type lists (FAQ Collections, Source Directory) have no "page" value.
			return url.searchParams.get('page') || url.searchParams.get('post_type') || '';
		} catch (error) {
			return '';
		}
	}

	var icons = {
		'publishrank-seo-dashboard': ['dashicons-dashboard'],
		'publishrank-seo-score': ['dashicons-chart-area'],
		'publishrank-author-expertise': ['dashicons-admin-users'],
		'publishrank-publisher-toolkit': ['dashicons-admin-tools'],
		'publishrank-image-optimizer': ['dashicons-format-image'],
		'publishrank-seo-internal-links': ['dashicons-admin-links'],
		'publishrank-link-intelligence': ['dashicons-networking'],
		'publishrank-local-seo': ['dashicons-location'],
		'uj-newsroom': ['dashicons-media-document'],
		'uj-newsroom-notifications': ['dashicons-bell'],
		'publishrank-search-console': ['dashicons-search'],
		'publishrank-sitemap-health': ['dashicons-sitemap'],
		'publishrank-indexnow': ['dashicons-upload'],
		'publishrank-baidu': ['dashicons-globe'],
		'publishrank-google-preferred-sources': ['dashicons-star-filled'],
		'publishrank-verification': ['dashicons-yes-alt'],
		'publishrank-schema': ['dashicons-editor-code'],
		'publishrank-breadcrumbs': ['dashicons-menu-alt'],
		'publishrank-site-navigation': ['dashicons-location-alt'],
		'publishrank-feeds': ['dashicons-rss'],
		'publishrank-woocommerce': ['dashicons-cart'],
		'publishrank-mastodon': ['dashicons-share'],
		'publishrank-seo-robots': ['dashicons-shield'],
		'publishrank-crawl-optimization': ['dashicons-performance'],
		'publishrank-llms-txt': ['dashicons-database-view'],
		'publishrank-analytics': ['dashicons-chart-line'],
		'publishrank-action-centre': ['dashicons-list-view'],
		'publishrank-insights': ['dashicons-lightbulb'],
		'publishrank-seo-redirects': ['dashicons-randomize'],
		'publishrank-seo-404': ['dashicons-warning'],
		'publishrank-traffic-guard': ['dashicons-lock'],
		'publishrank-seo-config-history': ['dashicons-backup'],
		'publishrank-seo-diagnostics': ['dashicons-heart'],
		'publishrank': ['dashicons-admin-settings'],
		'publishrank-onboarding': ['dashicons-welcome-learn-more'],
		'publishrank-modules': ['dashicons-admin-plugins'],
		'publishrank-access-shield': ['dashicons-shield-alt'],
		'publishrank-ai-visibility': ['dashicons-visibility'],
		'publishrank-publishing-desk': ['dashicons-clipboard'],
		'publishrank-whats-new': ['dashicons-megaphone'],
		'publishrank-schema-studio': ['dashicons-editor-table'],
		'publishrank-media-links': ['dashicons-admin-media'],
		'publishrank-seo-portability': ['dashicons-migrate'],
		'publishrank-theme-seo': ['dashicons-admin-appearance'],
		'publishrank-seo-inspector': ['dashicons-search'],
		'publishrank-roles': ['dashicons-groups'],
		'publishrank_faq': ['dashicons-editor-help'],
		'publishrank_source': ['dashicons-id-alt'],
		'uj-newsroom-board': ['dashicons-columns'],
		'uj-newsroom-calendar': ['dashicons-calendar-alt'],
		'uj-newsroom-activity': ['dashicons-backup'],
		'uj-newsroom-settings': ['dashicons-admin-generic'],
		'uj-newsroom-roles': ['dashicons-groups'],
		'publishrank-documentation': ['dashicons-book']
	};

	function addToolIcon(item) {
		var link = item.querySelector('a');
		if (!link || link.querySelector('.pr-submenu-icon')) {
			return;
		}
		var slug = pageSlug(link);
		var config = icons[slug] || ['dashicons-admin-generic'];
		var icon = document.createElement('span');
		icon.className = 'pr-submenu-icon' + ('publishrank-seo-dashboard' === slug ? ' pr-submenu-icon--brand' : '');
		icon.setAttribute('aria-hidden', 'true');
		if ('publishrank-seo-dashboard' !== slug) {
			var glyph = document.createElement('span');
			glyph.className = 'dashicons ' + config[0];
			icon.appendChild(glyph);
		}
		link.insertBefore(icon, link.firstChild);
		item.setAttribute('data-pr-page', slug);
	}

	function setupGroups(menu) {
		var items = Array.prototype.slice.call(menu.children);
		var currentGroup = null;
		var groupNumber = 0;
		items.forEach(function (item, index) {
			var link = item.querySelector('a');
			var marker = link ? link.querySelector('.pr-submenu-group') : null;
			if (marker) {
				var nextGroupIndex = index + 1;
				while (nextGroupIndex < items.length) {
					var nextLink = items[nextGroupIndex].querySelector('a');
					if (nextLink && nextLink.querySelector('.pr-submenu-group')) {
						break;
					}
					nextGroupIndex += 1;
				}
				var hasVisibleItems = items.slice(index, nextGroupIndex).some(function (candidate) {
					return !candidate.classList.contains('pr-submenu-hidden');
				});
				marker.remove();
				currentGroup = null;
				if (hasVisibleItems) {
					groupNumber += 1;
					currentGroup = 'group-' + groupNumber;
					var groupKey = currentGroup;
					var title = marker.textContent.trim();
					item.id = currentGroup;
					var toggle = document.createElement('button');
					toggle.type = 'button';
					toggle.className = 'pr-submenu-group-toggle';
					toggle.setAttribute('aria-expanded', 'false');
					toggle.setAttribute('aria-controls', currentGroup);
					toggle.innerHTML = '<span class="pr-submenu-group-toggle__label"></span><span class="pr-submenu-group-toggle__chevron" aria-hidden="true">⌄</span>';
					toggle.querySelector('.pr-submenu-group-toggle__label').textContent = title;
					item.parentNode.insertBefore(toggle, item);
					/* The group starts folded so the sidebar stays short. It opens when the reader opened it
					   before (remembered per browser) or when one of its screens is the current one. */
					var holdsCurrent = !!menu.querySelector('li.pr-submenu-more.current, li.pr-submenu-more > a.current');
					var remembered = false;
					try { remembered = window.localStorage.getItem('publishrankMenuMore') === '1'; } catch (error) {}
					var setOpen = function (open) {
						toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
						menu.classList.toggle('pr-more-open', open);
					};
					setOpen(holdsCurrent || remembered);
					toggle.addEventListener('click', function () {
						var open = toggle.getAttribute('aria-expanded') !== 'true';
						setOpen(open);
						try { window.localStorage.setItem('publishrankMenuMore', open ? '1' : '0'); } catch (error) {}
					});
				}
			}
			if (currentGroup) {
				item.setAttribute('data-pr-group', currentGroup);
			}
			addToolIcon(item);
		});
	}

	function init() {
		var menu = document.querySelector('#toplevel_page_publishrank-seo-dashboard > .wp-submenu') || document.querySelector('#toplevel_page_publishrank-seo-dashboard .wp-submenu');
		if (!menu) {
			return;
		}
		setupGroups(menu);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());

/* Phones: scroll the PublishRank navigation chip row so the current screen's chip is visible. */
(function () {
	'use strict';
	function reveal() {
		if (!window.matchMedia || !window.matchMedia('(max-width: 782px)').matches) { return; }
		var current = document.querySelector('.pr-simple-nav .pr-nav-main a.is-current');
		var row = current ? current.closest('.pr-nav-main') : null;
		if (!row || row.scrollWidth <= row.clientWidth) { return; }
		row.scrollLeft = Math.max(0, current.parentNode.offsetLeft - 12);
	}
	/* Phones: keep "More tools" collapsed on load so the screen's own content is not pushed below ~40 chips. */
	function collapseMore() {
		if (!window.matchMedia || !window.matchMedia('(max-width: 782px)').matches) { return; }
		var more = document.querySelector('.pr-simple-nav__more[open]');
		if (more) { more.removeAttribute('open'); }
	}
	function run() { collapseMore(); reveal(); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
}());
