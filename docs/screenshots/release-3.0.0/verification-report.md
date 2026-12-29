# PublishRank 3.0.0 — verification run

Test site: WordPress 7.2, PHP 8.3, SQLite (WordPress Playground), default block theme, administrator, Chromium.

## Feature checks (37 of 37 passed)

- PASS — designer preview reflects look + phone mode
- PASS — settings saved notice
- PASS — settings persist after reload
- PASS — front end uses saved look/mode
- PASS — desktop: shortened current keeps full title
- PASS — desktop: collapse control hidden
- PASS — exactly one BreadcrumbList with 5 items
- PASS — BreadcrumbList ends with the full title
- PASS — exactly one FAQPage with 3 questions
- PASS — FAQ answers in schema have no 'Copy link' text
- PASS — FAQ search filters to 1 question
- PASS — FAQ shows no-results message
- PASS — FAQ expand all
- PASS — FAQ collapse all
- PASS — FAQ copy link puts question URL on clipboard
- PASS — FAQ opens question from address fragment
- PASS — FAQ numbering shown
- PASS — TOC lists 4 headings incl. FAQ title
- PASS — TOC link jumps to heading
- PASS — phone wrap: all 11 looks show every crumb in full, no sideways scroll
- PASS — phone collapse: Home, …, parent, current visible
- PASS — phone collapse: … opens full path
- PASS — phone scroll: row opens on the current page, page itself does not scroll sideways
- PASS — phone back: single parent link
- PASS — hide current: not shown, still in markup and schema
- PASS — phone article: no sideways scroll with all blocks
- PASS — editor: all four blocks registered
- PASS — editor: Glass and Aurora presets offered
- PASS — editor: saved PublishRank blocks load as valid
- PASS — TOC shortcode: unique ids for repeated headings
- PASS — dashboard: feature switch saves
- PASS — sidebar: current screen visible and marked
- PASS — sidebar: submenu stays inside the sidebar
- PASS — sidebar: icons share one column
- PASS — sidebar: More tools opens
- PASS — toolbar drop-down: rows aligned and equal
- PASS — no JavaScript errors during the run

## Admin screens opened (55)

Each returned HTTP 200 with no PHP errors in the page, no JavaScript errors and no sideways scrolling at 1280px.

- Dashboard (`publishrank-seo-dashboard`)
- Features (`publishrank-modules`)
- PublishRank Setup (`publishrank-onboarding`)
- Analytics (`publishrank-analytics`)
- SEO Score (`publishrank-seo-score`)
- Author Expertise (`publishrank-author-expertise`)
- Publisher Toolkit (`publishrank-publisher-toolkit`)
- Image Optimizer (`publishrank-image-optimizer`)
- Content Graph (`publishrank-seo-internal-links`)
- Link Health Audit (`publishrank-link-intelligence`)
- Local SEO (`publishrank-local-seo`)
- Newsroom (`uj-newsroom`)
- Editorial Board (`uj-newsroom-board`)
- Newsroom Calendar (`uj-newsroom-calendar`)
- Activity History (`uj-newsroom-activity`)
- Notifications (`uj-newsroom-notifications`)
- Configuration (`uj-newsroom-settings`)
- Roles & permissions (`uj-newsroom-roles`)
- Google Search Console (`publishrank-search-console`)
- Sitemap Hub (`publishrank-sitemap-health`)
- IndexNow (`publishrank-indexnow`)
- Baidu & Search Engines (`publishrank-baidu`)
- Google Preferred Sources (`publishrank-google-preferred-sources`)
- Site Verification (`publishrank-verification`)
- Schema (`publishrank-schema`)
- Breadcrumbs (`publishrank-breadcrumbs`)
- Site Navigation SEO (`publishrank-site-navigation`)
- RSS Feeds (`publishrank-feeds`)
- Mastodon (`publishrank-mastodon`)
- Robots.txt (`publishrank-seo-robots`)
- Crawl Optimization (`publishrank-crawl-optimization`)
- AI & llms.txt (`publishrank-llms-txt`)
- PublishRank Insights (`publishrank-insights`)
- Redirects (`publishrank-seo-redirects`)
- 404 Monitor (`publishrank-seo-404`)
- Traffic Guard (`publishrank-traffic-guard`)
- SEO Configuration History (`publishrank-seo-config-history`)
- PublishRank Diagnostics (`publishrank-seo-diagnostics`)
- PublishRank Settings (`publishrank`)
- PublishRank Settings (`publishrank-pr-settings-titles`)
- PublishRank Settings (`publishrank-pr-settings-portability`)
- Help & documentation (`publishrank-documentation`)
- Access Shield (`publishrank-access-shield`)
- AI Visibility (`publishrank-ai-visibility`)
- Publishing Desk (`publishrank-publishing-desk`)
- News & What's New (`publishrank-whats-new`)
- Schema Studio (`publishrank-schema-studio`)
- Media Link Manager (`publishrank-media-links`)
- SEO Migration & Portability (`publishrank-seo-portability`)
- FAQ Collections (`publishrank_faq`)
- Source Directory (`publishrank_source`)
- WooCommerce SEO (`publishrank-woocommerce`)
- Theme SEO & Masking (`publishrank-theme-seo`)
- SEO Inspector (`publishrank-seo-inspector`)
- Roles & permissions (`publishrank-roles`)

## Not verified

PHP 7.4, MySQL/MariaDB, classic themes, Elementor and other page builders, right-to-left languages, WooCommerce screens with WooCommerce active, roles other than administrator, Safari and Firefox, a live site, and the plugin's own integration test suite (not part of the package).
