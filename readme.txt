=== PublishRank ===
Contributors: umarjaum
Tags: seo, sitemap, schema, news, redirects
Requires at least: 6.3
Requires PHP: 7.4
Tested up to: 7.1
Stable tag: 3.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: publishrank

SEO tools for news publishers: News SEO, sitemaps, schema, metadata, redirects, and technical controls.

== Description ==

PublishRank 3.2.0 adds the Smart Coach, a rebuilt Site Navigation, Schema Studio with 75 templates and every Schema.org type, a 12-step Setup Wizard and automatic year updates. PublishRank 3.0.0 brought the 2027 look, realigned navigation, phone-safe breadcrumbs, an upgraded FAQ block and Table of contents and Key takeaways blocks. PublishRank 2.26.2 added Edit SEO permission checks, a unified Classic Editor dock, a Media tab with image licence fields, expanded search and social preview simulations, and a new REST API for SEO, analysis, head output, schema and sitemaps. It also limits analytics collection and protects public REST data. Back up first and review settings on a staging copy before updating a busy production site.

PublishRank is a free, open-source WordPress SEO plugin for businesses, stores, service providers, bloggers, creators, news publishers, newspapers, magazines and editorial teams. It brings technical SEO, Local SEO, WooCommerce SEO, site maintenance and optional newsroom workflows together. Compare the feature set with your current setup before switching; features and workflows are not identical across plugins.

Requires WordPress 6.3+ and PHP 7.4+; tested up to WordPress 7.1. The 2.26.2 report records a WordPress 7.1.5, PHP 8.3 and SQLite test environment. WordPress 6.3 and PHP 7.4 were not runtime-tested in that report; PHP 7.4 received static compatibility scanning only.

Copyright and project rights: Muhammad Umar Jabbar.

Features include:

* Features screen (formerly SEO Modules) with instant on/off toggle cards for sitemaps, schema, social metadata, the live SEO score, internal links, breadcrumbs, redirects, the 404 monitor, robots.txt, llms.txt and IndexNow.
* Floating SEO Analysis panel in the editor with a live score ring out of 100, passed checks and items to improve, plus side-by-side Google, Facebook/LinkedIn and X previews.
* SEO titles, descriptions, canonicals, robots directives, Open Graph and X/Twitter metadata.
* Connected JSON-LD schema for organizations, people, webpages, articles, breadcrumbs and supported media/content types.
* XML sitemaps for posts, pages, taxonomies, authors, images and videos, including a Google News sitemap.
* Redirect management and a privacy-conscious local 404 monitor with normalized paths, grouped browser/mobile/crawler hits, referrer paths without query strings, noise suppression for assets and infrastructure probes, throttled and locked bounded writes, 90-day retention, searchable/sortable review, clearable logs, and same-site redirect creation.
* Per-article author schema overrides for author name, job title and image, plus selectable Article, NewsArticle and BlogPosting types.
* Migration & Portability workspace for Yoast SEO, Rank Math, All in One SEO, SEOPress and The SEO Framework, with preflight scans, safe merge/overwrite imports, preserved source metadata and normalized JSON exports.
* Global and per-content robots directives, including index/noindex and follow/nofollow controls, plus configurable robots.txt rules.
* Robots.txt controls, hreflang support and breadcrumbs.
* IndexNow notifications and manual URL submission (optional; sends eligible public URLs to the IndexNow service when enabled).
* Configurable llms.txt and optional llms-full.txt resources, with a public paginated schema-discovery endpoint linked from llms.txt.
* Editorial SEO analysis, internal-link recommendations, sitemap diagnostics and WP-CLI commands.
* Publisher Toolkit with permission-aware bulk SEO metadata editing, role-based access for the toolkit, and optional image alt-text assistance that preserves existing descriptions.
* **Access Shield** — PublishRank's own security module: custom sign-in address with protection of the default login routes, brute-force lockouts, two-factor authentication, CAPTCHA, IP and country rules, session limits, a security log, emergency recovery (`wp publishrank shield disable`) and live verification with signed reports.
* **Traffic Guard** — monitor or enforce mode, protection levels, a rule builder with conditions, priorities and test mode, temporary blocks that expire, rate limiting, bot classification with DNS-verified search crawlers, country allow/block lists, an event log with search, filters, export and false-positive reporting, and a rule tester.
* **FAQ block and FAQ collections** — an accessible accordion or list with layouts, icons, colours, spacing, style presets, drag-and-drop ordering, bulk editing, templates, search and expand/collapse controls; reusable collections with categories, duplication and JSON import/export. FAQPage structured data uses exactly the questions shown on the page, once per page.
* **SEO Inspector** — preview any page of your site as a search result and a social card, check titles, descriptions, canonicals, robots and headings, and validate every JSON-LD entity against documented required and recommended properties. Also checks pasted JSON-LD or HTML.
* **Source Directory** — your newsroom's own list of cited sources with editorial classifications, priorities, notes, usage counts and import/export, plus an editor panel that suggests listed sources, flags unlisted links and warns about sources you marked "Use with caution" or "Do not cite". It never marks a source as verified and never edits content on its own.
* Always-on technical source provenance markers in page source; they do not add a promotional link or visible footer credit.

PublishRank does not guarantee rankings, crawling, indexing, traffic, or inclusion in Google News. IndexNow is not supported by Google.

== Screenshots ==

1. The PublishRank dashboard in the current design: SEO, sitemap, schema and security status with real site data.
2. Live search snippet preview in the post editor, updated from unsaved edits, with Desktop and Mobile views.
3. Social sharing previews for Google, Facebook/LinkedIn and X built from the values PublishRank outputs.
4. Schema Studio on a phone: ready-made templates in Simple and Advanced modes, with a live JSON-LD preview of a real page.
5. Local SEO: business type, address, opening hours, services and multiple locations.
6. Access Shield sign-in page designer with a live desktop and mobile preview.
7. Traffic Guard in monitoring mode, with rules, countries and an activity timeline.
8. Traffic Analytics overview with visitors, page views, sources and countries.
9. WooCommerce SEO product preview: search snippet, score and Product structured data.
10. Sitemap Hub: your sitemap address, coverage and submission links.
11. New in 3.2.0: Smart Coach in the Classic Editor — what searchers want, a headline check and next steps most important first. It runs on your own site; no text is sent anywhere.
12. New in 3.2.0: the 12-step Setup Wizard, step 4 (site type). Recommended settings are applied only if you tick the box, and every step can be skipped and revisited.
13. New in 3.2.0: the Setup Wizard in Arabic (right-to-left), with the full PublishRank menu mirrored — the wizard, dashboard and settings work in 14 languages, and Schema.org type names stay untranslated so search engines still read them.
14. Site Navigation and the Setup Wizard in Urdu and Arabic (right-to-left): your own names for pages, 14 languages, and Schema.org type names left untranslated so search engines still read them.

== Source code ==
PublishRank includes reviewable PHP, JavaScript and CSS source. The maintained source repository is [github.com/Umarjaum/PublishRank](https://github.com/Umarjaum/PublishRank). First-party runtime assets in `assets/` are shipped unminified and human-readable; they are the source (there is no separate copy). Font Awesome Free 7.3.1 is bundled locally under `assets/vendor/fontawesome-free-7.3.1/` with its upstream license. There is no build step or third-party asset CDN request.

== Installation ==

1. Upload the `publishrank` folder to `/wp-content/plugins/`, or install the ZIP through **Plugins → Add New → Upload Plugin**.
2. Activate **PublishRank** from the Plugins screen.
3. Open **PublishRank** in the WordPress dashboard and complete the onboarding steps.
4. Review metadata ownership, schema, sitemap and robots settings before using the plugin on a production site.
5. Submit the sitemap index in your search engine webmaster tools when ready.

== Documentation ==

* In WordPress: **PublishRank → Documentation & Help** explains titles, variables, output controls, breadcrumbs, sitemaps, schema, robots, redirects, the robust 404 Monitor, IndexNow, Baidu, diagnostics, the admin menu and toolbar, the sitemap browser view, versions and troubleshooting.
* In the package: `docs/release-2.26.2/` contains the REST API reference and validation report for this release; the complete feature list and module guidance are available in PublishRank → Features and PublishRank → Documentation & Help.
* Online: [publishrankseo.vercel.app](https://publishrankseo.vercel.app/).

== Frequently Asked Questions ==

= Does PublishRank add anything to my page source? =
Technical HTML-source provenance markers are always enabled on public HTML pages and cannot be disabled in settings. Source markers are not added to feeds, REST/AJAX responses or sitemaps. Separately, PublishRank displays a small branded link in the WordPress admin footer.

= Which articles appear in the News sitemap? =
Published, public, indexable articles from the configured post types whose original publish time is inside the publication window (48 hours by default). Drafts, scheduled, private and password-protected posts, noindex posts and posts you excluded are left out. An empty sitemap is valid.

= How do I mark a live blog? =
Edit the post, open the Schema box, choose "Live Blog Post" as the schema type, and add timestamped updates in the Live coverage panel. Ordinary posts are never marked up as live blogs automatically.

= Which title and description variables are supported? =
The same fifteen variables work in global title templates, per-post SEO titles and per-post meta descriptions: %%title%%, %%sitename%%, %%site_description%%, %%category%%, %%primary_category%%, %%author%%, %%date%%, %%modified%%, %%excerpt%%, %%sep%%, %%page%%, %%id%%, %%permalink%%, %%focus_keyword%% and %%focuskw%%. Unknown variables are removed.

= Can I turn off schema, metadata or breadcrumbs separately? =
Yes. Output controls (Settings) switch metadata, the JSON-LD graph, the Organization/WebSite entities, the visible breadcrumb trail and BreadcrumbList data independently. All are enabled on new installs; existing choices are kept on upgrade. PublishRank only changes its own output: a logo, title, breadcrumbs or meta tags hard-coded by your theme or another plugin are not rewritten. Choose "Structured data only" breadcrumb placement if your theme prints its own trail.

= Known limitations =
A classic theme that hard-codes a <title> tag and does not declare title-tag support can print two titles. Per-post templates that were saved by an older release with %%date%% or %%category%% were stored damaged and must be re-entered. Global meta-description templates are not available; use per-content SEO overrides and the configured description fallbacks instead. Open Graph and X/Twitter title and description overrides support the same registered template variables as SEO titles and descriptions. No plugin can force Google to show sitelinks; Site Navigation SEO only improves the signals. Arabic and Urdu use light, rule-based stemming (not full morphological analysis), and inclusive-language rules are available for English only. WooCommerce product schema is generated by WooCommerce and enriched by PublishRank, so variable-product offers follow WooCommerce's own output.

= What does the XML sitemap page in my browser show? =
A readable view of the same sitemap search engines fetch as plain XML: totals, a content showcase bar with each type's share, one card per content type, and URL tables with filtering for child sitemaps. Use View raw XML to see exactly what crawlers receive. The view never changes the XML.

= How does the 404 Monitor work? =
Turn it on with **Turn on 404 monitoring** on **PublishRank → 404 Monitor** (or in **Features** or **Settings**), then review entries at **PublishRank → 404 Monitor**. The monitor aggregates normalized paths by browser, mobile or crawler category, records hit counts and first/last seen times, and keeps only the latest useful referrer path without storing IP addresses, cookies, request bodies or full query strings. It ignores admin, AJAX, cron, REST, non-GET/HEAD, common static-asset and infrastructure-probe requests. The log is rate-limited, protected against concurrent write loss, retained for 90 days and capped at 500 entries. Administrators can search paths, filter visitor categories, sort by hits or recency, dismiss entries, clear the log, or create validated same-site redirects. It is a bounded diagnostic aid, not a complete access log, analytics system, WAF or DDoS defense.

= Where is the complete feature list? =
Inside WordPress, PublishRank → Features lists every module with a switch, and PublishRank → Documentation & Help explains each one. The package includes a 2.26.2 REST API reference and validation report under `docs/release-2.26.2/`.

= Which logo does PublishRank use? =
One file, `assets/images/publishrank-brand-mark.png`, shown in the admin sidebar, toolbar, screen headers, setup wizard and sitemap view. No SVG or alternate icon files are packaged.

= Why does the PublishRank admin dropdown have no custom background? =
It uses WordPress's native submenu colours so it matches every admin colour scheme.

= Is PublishRank free? =
Yes. PublishRank is released under the GPLv2-or-later license. The plugin does not require a paid AI API key for its core functionality. Optional integrations such as IndexNow require an administrator to enable them.

= What happens when I activate PublishRank? =
On first activation, an administrator sees a one-time PublishRank News prompt with **Enable live News**, **No thanks — keep News off**, and **Not now** options. Enabling the feed is the only choice that permits a News request. Declining or dismissing leaves News off; you can enable it later at **PublishRank → News**. If an administrator had already enabled News, that saved choice is preserved.

= Is PublishRank an alternative to Yoast SEO or Rank Math? =
PublishRank is another free WordPress SEO plugin option, with a focus on technical SEO and publisher workflows such as News XML sitemaps, redirects, robots controls, schema, and link auditing. It is not a drop-in clone of Yoast SEO or Rank Math, and feature coverage differs. Review compatibility and avoid letting multiple plugins output duplicate titles, canonicals, robots directives or schema.

= Is PublishRank only for news websites? =
No. It is designed with publishers in mind but can also be used on blogs, business websites and other WordPress sites.

= Does PublishRank require a paid API key? =
No. The core plugin runs locally. IndexNow is optional and uses the public IndexNow service when enabled by an administrator.

= Does IndexNow guarantee indexing or submit URLs to Google? =
No. IndexNow requests are shared with participating search engines, but acceptance does not guarantee crawling or indexing. Google does not support IndexNow.

= Can I use PublishRank with another SEO plugin? =
The plugin can detect several SEO plugins, but two plugins outputting titles, canonicals, robots tags or schema at the same time can create duplicates. Configure only one plugin to own each output.

= Does PublishRank add a visible public credit? =
No. PublishRank adds no visible credit to your site footer. Technical source provenance is disclosed in PublishRank Settings and always remains enabled on public HTML pages.

= Where can I find documentation and support? =
Visit the [PublishRank website](https://publishrankseo.vercel.app/) for documentation and support information.

== Privacy ==

PublishRank does not send publisher content, visitor data or statistics to PublishRank. Core metadata and schema are generated locally.

**Local first-party visitor analytics (on by default, can be turned off under PublishRank → Analytics → Settings).** A small inline script reports each page view to this site's own REST endpoint. Nothing is sent to another company and no cookies are set. Stored as daily totals: page path (no query string), referring site, `utm_source` / `utm_medium` / `utm_campaign`, country (from the host or CDN header when present, otherwise estimated from the browser time zone), device type, browser and operating-system family, and time on page. Daily totals are kept for the retention period you choose (30 days to 3 years, 13 months by default).

**Pseudonymous identifiers.** To count a visitor once per day the server builds a code: a truncated SHA-256 hash of the IP address, the browser user agent and a random salt that is replaced every day. The IP address is processed in memory only and is never written to the database. The code is stored for up to two days with the last page viewed, country and traffic source, and codes from different days cannot be linked. This is pseudonymous personal data, not anonymous data; mention it in your privacy policy (a suggested text is added to Settings → Privacy → policy guide). A hashed per-client counter that lives about one minute is used for rate limiting.

**Opt-out.** With "Respect Do Not Track and Global Privacy Control" on (default), browsers sending either signal are skipped in the page script and again on the server. The `[publishrank_analytics_optout]` shortcode gives visitors a button that stops measurement for their browser (stored in the browser's local storage, not on the server). Logged-in editors and administrators are not counted by default. Known bots are excluded and the endpoint is rate limited.

**Deletion.** An administrator can delete all collected visitor data from the Analytics settings; the short-lived visitor codes are always deleted when the plugin is uninstalled, and the daily totals and all other tables are removed too when "Delete data on uninstall" is switched on (off by default so a reinstall keeps your history).

Other modules keep local security records that include IP addresses (Access Shield sign-in log, Traffic Guard event log) for their own retention periods; these never leave the site.

The technical source marker does not contain an external link. Optional integrations below make requests only when configured or explicitly enabled; remote services and OAuth providers may receive the originating server or browser IP address and standard connection metadata. Review the relevant provider policies and your own privacy obligations before enabling an integration.

== Terms and Conditions ==

PublishRank is provided under the GPLv2-or-later license. The plugin does not guarantee rankings, crawling, indexing, traffic, or inclusion in Google News. Technical provenance markers are present in public HTML source by default and can be hidden under Crawl Optimization.

== External Services ==

**Google Search Console (optional, your own Google OAuth client).** Nothing is sent to Google until an administrator saves their own Google OAuth client ID and secret on the Search Console screen and selects **Sign in with Google**. The administrator's browser is then sent to Google's OAuth page (`accounts.google.com`) and returns to this site's callback URL; the authorization code is exchanged directly between this WordPress server and Google (`oauth2.googleapis.com`) using PKCE. PublishRank requests only the read-only `webmasters.readonly` scope. The client secret and the refresh token are stored encrypted with WordPress salts; no PublishRank-operated server is involved and no Google data is sent to PublishRank. On connection, then hourly (WP-Cron) and when an administrator clicks Refresh, the server asks the Google Search Console API (`www.googleapis.com`) for the verified property list and sends the selected property, date ranges and search type to retrieve daily, hourly, query, page, Discover and Google News totals. A URL Inspection action also sends the entered public page URL, property and WordPress locale. Returned metrics are cached locally. **Disconnect** asks Google to revoke the grant (`oauth2.googleapis.com/revoke`) and deletes the stored credentials and cached data. Google may also be opened in the administrator's browser for the optional Rich Results Test, which receives the public URL the administrator chose to test. Google policies: [Google API Services User Data Policy](https://developers.google.com/terms/api-services-user-data-policy), [Google APIs Terms](https://developers.google.com/terms), and [Google Privacy Policy](https://policies.google.com/privacy). PublishRank's use of information received from Google APIs adheres to the Google API Services User Data Policy, including the Limited Use requirements.

**PublishRank News & What's New (on by default, can be turned off).** Twice a day (WP-Cron) and when an administrator clicks **Check now**, the server requests the public file `https://publishrankseo.vercel.app/publishrank-feed.json` from the official PublishRank website to show announcements and release notes on the News & What's New screen. The request carries no site information: no site address (a neutral `PublishRank/<version>` User-Agent replaces WordPress's default), no cookies, no user, settings or statistics; only the standard HTTP connection data (such as the server's IP address) reaches the website host, Vercel. HTTPS certificate checks are enforced, redirects are not followed, and only plain text and links to the official website are accepted; the feed cannot run code, change settings or install updates. Turn it off under News & What's New → Settings or define `PUBLISHRANK_DISABLE_NEWS_FEED` in wp-config.php; the changelog bundled with the plugin is then shown. See the [PublishRank privacy policy](https://publishrankseo.vercel.app/privacy) and [Vercel Privacy Policy](https://vercel.com/legal/privacy-policy).

**Have I Been Pwned password check (Access Shield, optional).** When the breached-password check is on, setting a new password for a protected role sends only the first five characters of the password's SHA-1 hash to `https://api.pwnedpasswords.com/range/` (k-anonymity). The password itself, the full hash, the username and the site address are never sent; the comparison happens on your server. If the service cannot be reached, the password is accepted. See the [Have I Been Pwned privacy policy](https://haveibeenpwned.com/Privacy) and [Pwned Passwords API documentation](https://haveibeenpwned.com/API/v3#PwnedPasswords).

**IndexNow (optional).** When enabled, eligible public URLs are submitted after supported publish/update/delete events, manual submission, or a retry. The request to `https://api.indexnow.org/indexnow/` includes the site's host, IndexNow key, public key-location URL and submitted URL list. The plugin keeps a bounded local submission history including URLs and response statuses. Acceptance is not proof of crawling or indexing, and Google does not participate in IndexNow. The official [IndexNow Terms of Service](https://www.indexnow.org/terms) identify Yandex, Seznam and Microsoft as sponsors. See their [Yandex Privacy Policy](https://yandex.com/legal/privacy/), [Seznam Privacy Policy](https://o-seznam.cz/ochrana-udaju/) and [Microsoft Privacy Statement](https://privacy.microsoft.com/en-us/privacystatement).

**Baidu Search Resource Platform submission (optional).** An administrator can submit up to 2,000 same-host public URLs manually, or explicitly enable automatic submission for newly published eligible posts. The request is sent over HTTPS to the Baidu endpoint configured by the publisher and includes the submitted URL list; the endpoint URL itself contains the publisher's Baidu site identifier and token. The endpoint is encrypted in the WordPress database; Baidu receives the endpoint credentials and URLs to process the request. A bounded local history stores response counts/status, not the submitted URLs or response body. A submission is not an indexing guarantee. See the [Baidu Search Resource Platform Agreement](https://ziyuan.baidu.com/college/articleinfo?id=1613), [Baidu Privacy Protection Statement](https://www.baidu.com/duty/yinsiquan.html), and [Baidu Disclaimer](https://www.baidu.com/duty/index.html).

**Publisher diagnostics (optional, administrator-triggered).** The live frontend scan requests the site's own homepage, latest article, sitemap index and up to ten same-origin child sitemaps from the site's server and analyzes the returned HTML/XML locally. It does not follow HTTP redirects, and sitemap child URLs on another origin are not requested. The IndexNow key check requests the site's own public key file. Publisher Link Intelligence analyzes locally available site data. Only when an administrator ticks **Also check external links** and starts a scan, the site's server sends HEAD/GET requests to the external URLs already linked in the site's own content to read their HTTP status; nothing else is sent and no data is shared with PublishRank.

**Traffic Guard (optional, local-only).** When enabled, validated request IPs and configured IP/CIDR and country rules are compared locally. The plugin reads `CF-Connecting-IP`, `X-Forwarded-For`, or `CF-IPCountry` only when the direct network peer is inside an administrator-configured trusted-proxy CIDR. It makes no GeoIP API requests, stores no per-visitor IP address, and sends no Traffic Guard data to PublishRank or another service. Country rules require a trusted proxy that supplies a valid country header; missing or invalid country data is allowed through. Country geolocation is approximate, and this feature is not a WAF or DDoS defense. Administrator requests and key WordPress recovery, API, feed, robots, and sitemap routes are exempt. When a request would be blocked and its User-Agent claims to be a major search-engine crawler, the server performs a reverse DNS lookup of the visiting IP and a forward lookup of the returned host name to confirm it (the verdict is cached under a salted hash, not the IP). These are DNS lookups made by your server, not HTTP requests, and no data is sent to PublishRank.

**Feed validation (administrator-triggered).** The RSS Feeds screen requests the site's own feed URLs from the site's server to check that they are valid XML and to show a preview. No other site is contacted.

Other website links in the administration interface (including the Schema.org vocabulary and links to provider documentation) are ordinary references, not background API integrations. PublishRank's source-provenance markers are technical metadata only; the plugin does not insert a visible footer credit or promotional link.

= Schema.org vocabulary check (optional, on request) =

Schema Studio includes the Schema.org vocabulary in the plugin. When an administrator presses "Check schema.org for new types" in Schema Studio settings, PublishRank downloads the current vocabulary file from https://schema.org/version/latest/schemaorg-current-https.jsonld to find types added since this release. No site or visitor data is sent; the request is made only when that button is pressed. Schema.org terms: https://schema.org/docs/terms.html

== Changelog ==

= 3.2.0 =
* **Fixed: custom names in Site Navigation were replaced by "Sample".** A name you type for a page now appears in the preview and in the published structured data. Site Navigation was rebuilt: several navigation groups, custom links, drag-and-drop ordering, two levels, your own name per page, checks for duplicate and invalid addresses, the option to follow a WordPress menu (including its Navigation Labels), a live preview and an option to use the same names in breadcrumbs.
* **Fixed: Article schema showed "Sample" instead of your headline.** A headline or name you enter in Schema Studio, or per article, now reaches the preview and the live page in Simple and Advanced mode.
* **Schema Studio:** the two modes are now called Simple and Advanced. 75 ready-made templates in 19 categories (articles, organisations, people, products, services, events, education, health, food, media, books, software, podcasts, jobs, places, reviews and more). The type chooser lists every Schema.org type (1,016 types, 1,624 properties bundled); "Check schema.org for new types" adds types published later. Advanced mode can add any property and can import pasted JSON-LD. The preview uses a real page that matches the template instead of "Sample Page".
* **New: Smart Coach in the editor** (block editor and Classic Editor). Tells you what a searcher most likely wants for your focus keyword and whether the article delivers it, checks the headline (length, shape, word balance), lists the next steps most important first with why and how, shows what the text is mostly about and questions readers ask. It runs on your own site: no text is sent to any service and no account or key is needed.
* **New: automatic year.** Copyright notices and year tokens follow the current year (`%%currentyear%%`, `[publishrank_year]`, `[publishrank_copyright]`). Publication years and historical dates are never changed. Can be switched off.
* **Setup Wizard: 12 steps** (welcome, publisher, details, site type, social, search appearance, sitemaps, schema, technical SEO, local, security, review). Real fields with validation, Back, Skip, Save & exit, and revisiting. Existing settings are only changed when you save a step; recommended settings for a site type are applied only if you tick the box. Hiding the sign-in page is now optional in the wizard.
* **Access Shield, hidden sign-in address:** closed a way to reach the standard sign-in page with a doubled slash (`//wp-login.php`), and fixed an error page with classic themes when the hidden address was active. Tested with four themes.
* **How-to hints:** every main screen has a short "How to use" box with one ? mark. Close it with × and it stays closed for you; the ? brings it back.
* **Classic Editor:** the recommendation now explains the benefits and that nothing is switched for you. The Smart Coach, SEO analysis, article settings and schema controls were tested with Classic Editor active.
* **Languages:** the translation template was regenerated (8,379 texts). Starter translations of the menu, the Setup Wizard steps, common buttons and the Smart Coach headings for Arabic, Persian, Hindi, Bengali, Chinese (Simplified), Japanese, Korean, Russian, French, German, Spanish, Portuguese (Brazil and Portugal); Urdu keeps its existing translation (about 28%). Other texts stay in English until translated. Right-to-left layout checked in Arabic and Urdu. Schema.org type and property names are never translated.
* **Responsive:** every PublishRank screen was checked at 390, 768, 1024 and 1366 pixels; the Media Links toolbar no longer runs off the screen on laptops.
* Existing settings, saved schema templates and public output of unchanged features are preserved. See `docs/release-3.2.0/`.

= 3.1.1 =
* **Fixed: the Action Centre was missing from the PublishRank menu.** It was only reachable from a card far down the dashboard. It now sits directly under Dashboard in the WordPress sidebar and in the PublishRank navigation, on desktop and phone.
* The Action Centre carries a "New" label in the sidebar, in the PublishRank navigation and on its dashboard card.
* The PublishRank menu now follows one sequence in the WordPress sidebar and in the PublishRank navigation: Dashboard, Action Centre, Newsroom, then measuring, then features, settings, setup and help.

= 3.1.0 =
* **Fixed: button labels on the dashboard tool cards were invisible** (white text on a white button) in the 3.0 "Aurora" look. Every PublishRank screen and the editor were re-checked for unreadable text at desktop and phone width.
* **New: Action Centre.** One screen that lists what needs attention, with the evidence and the workflow that fixes it. Tabs: Action queue, Query Intelligence, Click Rescue, Content Decay, Topic Clusters, Site Audit, Issues, Settings.
* **New: Query Intelligence.** Search Console queries with their pages, clicks, impressions, CTR, position, intent, branded or non-branded, change against the previous equal period and a recommended action; filters, date comparison, pagination and CSV export; Google Discover and Google News shown separately when Google returns them; visibility by country and device. Pages competing for one search are marked "Review" or "Normal" with the reason; merging is never recommended on overlap alone.
* **New: Click Rescue.** Finds snippets that earn fewer clicks than their position suggests, explains why from the real queries, offers alternative titles and descriptions from the local suggestion engine with desktop and mobile previews, applies an approved change with a stored revision, rolls it back, and compares performance once a full period has passed. No ranking improvement is promised.
* **New: Content Decay.** Pages losing clicks, impressions, position, CTR or query coverage across equal periods, with configurable thresholds, a minimum-data floor, per-page history, affected queries, possible reasons and recovery steps. Also lists articles not updated for a long time.
* **New: Topic Clusters.** Create, rename, edit and delete clusters; suggested groups; pillar detection; missing pillar links; overlapping subjects; a link map; content gaps from search data. Articles are never merged, rewritten or linked automatically.
* **New: Site Audit.** A bounded first-party crawler (own host only, private addresses refused, limits on addresses, depth, size and time, exclusion rules, batches under a lock) that reports errors, broken internal links, redirect chains and loops, canonical conflicts, noindex conflicts, duplicate or missing titles and descriptions, heading problems, images without alt text, invalid JSON-LD and pages nothing links to. Progress bar, re-check of problems and changed pages, optional weekly or monthly schedule, run history and CSV export.
* **New: Issue Resolution Centre.** Every problem is stored once (de-duplicated), with evidence, explanation, recommended correction, available automatic fix, review status and history. Filters for critical, warning, informational, resolved and ignored.
* **Article editor: Deep content analysis** in the block editor and the Classic Editor: thin, empty and vague sections, heading order, planned sub-topics not covered, repeated paragraphs, names written two ways, unexplained abbreviations, statements from unnamed sources, absolute claims and unattributed figures (flagged for editorial verification only), old years described as current, the opening paragraph, image alt text and captions, a structured brief, an editorial checklist saved with the post, and related articles. Every finding says why it was flagged.
* Database version 9 adds four tables; existing tables, settings and public output are not changed. See `docs/release-3.1.0/`.
* Not in this release: the remaining parts of the 3.1 plan (Schema Studio 2.0, Search Appearance suite, Image Optimization 2.0, AI Visibility 2.0, Internal Link Intelligence 2.0, Newsroom 2.0, WooCommerce 2.0, Local SEO 2.0, Sitemap and Analytics Intelligence 2.0). They are listed in `docs/release-3.1.0/IMPLEMENTATION-REPORT.md`.

= 3.0.0 =
* **New look for 2027 ("Aurora").** Every PublishRank screen has a new colour system (violet, magenta and cyan on a light canvas), frosted-glass cards, gradient buttons, pill tabs and clearer focus rings. It is one stylesheet loaded last (`assets/css/theme-2027.css`); no setting, markup or front-end output depends on it. People who ask their system for reduced motion or reduced transparency get still, solid cards.
* **Navigation realigned.** The PublishRank item in the WordPress sidebar, its submenu, the "More tools" group and the toolbar drop-down now sit on one grid: a fixed icon column, one inset for every row, equal row heights and a clear marker for the current screen. The toolbar drop-down has an icon per entry and larger rows. The workspace navigation inside PublishRank screens stays in view while you scroll.
* **Fixed: the screen you were on disappeared from the sidebar** when it belonged to a folded group (for example Breadcrumbs). The current screen is now always listed and highlighted.
* **Fixed: breadcrumbs were cut off on phones.** The current page was shortened with "…" and the Arrows and Steps looks ran off the screen. Long titles now wrap, and a new "On phones" setting offers four behaviours: wrap (default), one swipeable row that opens on the current page with edge fades, collapse the middle ("Home › … › Section › Page", the … opens the full path without JavaScript) and a single "‹ Section" back link. Every behaviour keeps the full trail in the page and in the BreadcrumbList data.
* **Breadcrumbs: three new looks** (Glass, Gradient, Outline), an option to hide the current page in the visible trail, an option to shorten the current page on wide screens, a Desktop / Phone switch on the live preview, and the same options in the block and the shortcode (`mobile`, `hide_current`, `truncate`).
* **FAQ block:** Glass and Aurora style presets, an optional two-column layout, numbered questions, a "Copy link" for each answer, a smooth open and close animation where the browser supports it, a "no questions match" message for the search box, and questions that open when the address fragment changes. FAQPage structured data is unchanged.
* **New block: Table of contents.** Jump links built from the headings of the published page (including headings printed by other blocks), with heading ids added automatically, optional numbering, an optional fold, a highlight for the section being read, three style presets, and the existing `[publishrank_toc]` shortcode accepts the same options as attributes (`title`, `max_level`, `numbered`, `collapsible`, `style`); the bare shortcode keeps its 2.x output. Nothing is printed for pages with fewer than two headings.
* **New block: Key takeaways.** A short summary box (check marks, dots or numbers) with the same style presets. It adds no structured data, because no rich result exists for it.
* **Fixed: labels on settings screens broke letter by letter** when the content column was narrow.
* Titles, descriptions, canonicals, robots output, sitemaps and JSON-LD are not changed by this release.

= 2.28.0 =
* **Shorter PublishRank menu.** The WordPress sidebar now shows only the main screens (Dashboard, Features, Setup, Analytics, Newsroom, Settings, Help). Every other screen sits in a “More tools” group that starts folded, opens with one click (remembered per browser) and opens by itself while you are on one of its screens. No screen was removed and every direct link still works.
* **Shorter, clearer SEO panel in the block editor.** The six tabs fit on one row, the header shows the score and its rating in one line, the score summary is compact, and each check shows its title with the explanation one click away (the first item to improve starts open). Section titles are shorter. The Insights tab lists the categories as compact rows instead of large cards.
* **New: Minor edit.** A tick in the editor of a published post (“Minor edit: keep the Last updated date”) saves a typo fix without moving the modified date, so structured data, sitemaps and the “Updated” label do not claim a fresh update. It applies to one save only, never changes the publication date, never applies when the headline, date or status changes, and each use is recorded on the post. Available in the block editor and the Classic Editor; switch it off with the `publishrank_minor_edit_enabled` filter.
* **Fixed: roles without the “Edit SEO fields on posts” permission saw editable SEO fields in the block editor.** The server already refused the save, but the panel did not show its read-only notice or lock the fields, and the Media tab was offered. The panel is now read-only for those roles, with an explanation of which permission to ask for.

= 2.27.1 =
* **Fixed: the top toolbar showed every icon twice after a WordPress update.** With “Hide the WordPress version” on (the default), PublishRank removed `?ver=` from WordPress’s own CSS and JavaScript links, so browsers and CDNs kept the previous release’s files after an update (seen on WordPress 7.2, where the toolbar icons changed). The version is now replaced by an opaque code that changes with every WordPress release: the version stays hidden and caches refresh. Regression test added.

= 2.27.0 =
* **News sitemap: editing an older article no longer brings it back.** An article is listed while its original publication date is inside the freshness window (unchanged: 1 to 168 hours, so a seven-day window keeps working exactly as configured). An edit inside the window only updates the last-modified time; an edit after the window does nothing. The publication date is never changed. The former "Also list articles that were edited recently" option is retired: its stored value is kept for export and rollback but no longer has an effect. Entries are ordered by publication date.
* **Privacy: analytics documentation now matches the code.** The readme said the plugin had no visitor analytics; it has a first-party tracker that is on by default. The Privacy section, the Analytics settings screen and a new suggested text in the WordPress privacy-policy guide now describe what is stored, that the daily visitor code is pseudonymous (built from the IP address, browser and a salt replaced every day; the IP address itself is never stored), retention, and that nothing leaves the site.
* **Privacy: Do Not Track and Global Privacy Control are honoured on the server too**, not only in the page script. New `[publishrank_analytics_optout]` shortcode gives visitors an opt-out button (stored in the browser). Visitor codes are now deleted after one day instead of two, also when WP-Cron is not running, and always on uninstall. A 30-day retention choice was added.
* **Privacy: PublishRank post meta is no longer public in the core REST API.** `/wp/v2/posts` returned the focus keyword and other registered PublishRank meta to anonymous visitors. It is now returned only to users who can edit the post; the block editor is unaffected.
* **Privacy: keyphrases are no longer printed in public keywords.** The focus keyword and secondary/related keyphrases were added to `keywords` in structured data and the keywords meta tag. Tags, categories and the entity topic are still used. Return true from the `publishrank_public_keyphrases` filter to restore the old output.
* **Newsroom: the duplicate-headline check no longer reveals a colleague's unpublished headline** to users who cannot open that post; they still get the duplicate warning.
* **Fixed: search-result pages** used the homepage as canonical URL and schema ID and had the title "Archives". They now use their own address and "Search results for …".
* **Fixed: sitemaps kept the old address after the site address or permalink structure changed.** Changing them now refreshes every sitemap. Moving an article into an excluded category refreshes the News sitemap at once.
* **Fixed: large sites could miss sitemap files in the index.** When a content type grew past 50,000 URLs, the index kept listing the old number of files until a background recount ran (up to six hours without WP-Cron). The index now follows the count immediately and recounts on demand when the background job is overdue.
* **SEO score: honest ceilings.** A very short article can no longer be rated "Good": the score is limited to 69 while the article is too short and to 79 while three or more checks fail, and the score card says why. Filter: `publishrank_seo_score_ceiling`.
* **Dashboard:** feature names wrap instead of being cut off.
* **Tests:** new integration tests for the News sitemap window, analytics privacy, REST permissions for every role, Traffic Guard decisions, sitemap files and the SEO score, plus `tests/run.php` to run them all. Evidence: `docs/release-2.27.0/`.

= 2.26.2 =
* **Security: SEO editing now needs the "Edit SEO" permission.** Saving SEO fields from the editor, the block editor's REST requests, Localized SEO and Live Blog fields all check it together with "edit this post". Roles that could already edit posts keep it after the update (permission registry 6), so nobody loses access; you can now remove it from a role in PublishRank → Roles.
* **Fixed: saving in the block editor ran other plugins' save actions twice.** The editor bridge used to replay every `save_post` handler on the site. It now runs only PublishRank's own field savers, once, and IndexNow, sitemaps, link counts, analytics, Markdown delivery, the schema index and Article Intelligence no longer react to the bridge request. Add-ons that relied on the old behaviour can use the `publishrank_editor_bridge_replay_all_hooks` filter. While the bridge saves, the editor's Save button is locked.
* **Classic Editor: all seven SEO boxes in one dock.** Fields, Preview, Analysis, Schema, Multilingual and Media tabs, with field sub-tabs; the dock can be floated, dragged, resized (size remembered) and shows the live score. Clicking a tab always opens it; the arrow folds the panel. Users without the Edit SEO permission see the values read-only.
* **New Media tab (block and Classic editor).** Lists every image the item uses (featured, social, author, video thumbnail, images in the content), local or external. Edit Media Library alt text, title, caption, description and the new credit/licence fields in place, with protection against overwriting someone else's change (HTTP 409). Check an external social image address, pick a social image, or start a safe dry run to point every use of a file to a new address (applied in Media Link Manager).
* **Image licence metadata.** Credit line, creator, copyright notice, licence URL and "where to license" page per image, printed on ImageObject as `creditText`, `creator`, `copyrightNotice`, `license` and `acquireLicensePage` (Google image metadata). IPTC credit and copyright from uploads are used when the fields are empty.
* **Previews: Bing, LinkedIn and WhatsApp.** The search preview switches between Google and Bing (desktop/mobile); Facebook, LinkedIn, WhatsApp and X are separate cards with the real image size, aspect ratio and a warning when the image is too small. Every card is labelled as a simulation.
* **Block editor sidebar.** Visible "SEO" button with the live score in the toolbar, drag-to-resize sidebar (width remembered), resizable floating window, crimson accents everywhere, read-only notice.
* **New REST API (`publishrank/v1`).** `GET/PATCH /posts/{id}/seo`, `GET /posts/{id}/analysis`, `GET /posts/{id}/head` (title, meta, links and JSON-LD for headless sites), `GET /posts/{id}/schema`, `GET /sitemaps`. See `docs/release-2.26.2/REST-API.md`.
* **Privacy: focus keyword and keyphrases are no longer public in the REST API.** The `publishrank_seo` REST field returns editorial strategy fields only to users who can edit the post (`publishrank_rest_public_editorial_fields` restores the old behaviour).
* **Analytics: rate limit** on `/publishrank/v1/collect` (120 hits per minute per visitor, filterable) and over-long paths are rejected.
* **Fixed: invalid schema type "SatireNewsArticle".** It is not a schema.org type; the option is now SatiricalArticle and posts saved with the old value output SatiricalArticle automatically.
* **Schema Studio:** each Google requirement shows the date it was last reviewed.
* **Removed the stale `src/assets/` copies** (they had drifted from the shipped files). `assets/` is the only source.
* **PHP 7.4:** one closure that PHPCompatibility flagged for PHP 7.4 was changed.

= 2.26.1 =
* **Tidier dashboard.** Feature switches stay one row tall (integrations that need another plugin now show a short "Needs WooCommerce · Get the plugin" line instead of a large box that stretched the whole row), the "Your site today" numbers are readable again with the score ring beside its text, Sitemap URLs and Current configuration sit side by side on wide screens, Tools Showcase uses compact cards, and the Technical health table turns into stacked rows on phones.
* **Movable SEO window and green length bars.** The PublishRank SEO editor can be popped out of the sidebar (button in its header, the Post tab panel, the Options menu or Preferences) into a window you can drag anywhere, minimise to its title bar, resize and dock back; its position is remembered. On phones it opens as a bottom sheet. Title and description length bars in the Google, social and live previews are green inside the recommended range, amber when short and red when too long or missing.
* **Google and social previews in the editor sidebar.** Google result preview (desktop/mobile) above the SEO title and description, Facebook/LinkedIn and X card previews at the top of the Social tab, and a compact Google preview in the Post tab panel, all updating live from unsaved edits.
* **One SEO editor in Gutenberg.** All PublishRank SEO editing (overview and score, search appearance, title and description, focus keywords, social previews, canonical and robots, Schema Studio, advanced, internal links, Article Intelligence, newsroom details and diagnostics) now lives in a single panel in the permanent right-hand sidebar. It is listed in the editor's Options menu as "PublishRank SEO editor" and "PublishRank SEO panel" on desktop and on phones, can be pinned or closed, and remembers your last section, expanded state and density. "Reset editor preferences" restores the defaults.
* **No more SEO boxes below the Gutenberg editor.** SEO Overrides, Schema Selection, Schema Studio, Schema Library, Localized SEO, Article Intelligence and Live Preview are no longer registered below the block editor; their fields moved into the sidebar and still save to the same post meta. The Classic Editor keeps its consolidated SEO box. Mastodon sharing and newsroom source review are unchanged.
* **Fixed: opening an SEO tab could mark the post as changed** ("unsaved changes" prompt) without any edit. The older floating dock no longer tracks changes inside the block editor.
* **Schema Studio guided workflow:** searchable, ranked schema type picker with descriptions, a step-by-step path (type → properties → values → data mapping → preview → validation → save), clearer separation of Schema.org validity, Google requirements and optional recommendations, and a preview that never reports rich-result eligibility for an entity that is not printed on the sample page.
* **New: Media Link Manager** (PublishRank → Media Links). Search media by file name, title, ID or any URL (including size variants and query strings), see dimensions, type, size, original and current URL, and every reference PublishRank can find: post content, block attributes, featured images, post meta, term and user meta, options, comments, WooCommerce galleries and variation images, SEO/social/schema images and logos. Unsupported or ambiguous references (for example PHP objects inside serialized data) are listed, never silently changed.
* **Safe media URL changes:** rename a file, move it to another uploads folder, point references at another URL, or re-base a whole media host. Each change starts as a dry run with a record-by-record preview, checks destination collisions and MIME type, applies in batches inside a database transaction where available, keeps a reversible change log, never rewrites attachment GUIDs, keeps the original file until you finalise, verifies the new URL and the updated records, and can be retried or rolled back. Finalising can add a redirect from the old file address.
* **Media health scan:** missing files, duplicate files and content that links to uploads that no longer exist.
* **Media host / CDN:** optional rewriting of attachment URLs, srcset and content images to your configured media host, with a connection test.
* **New permission:** "Manage media links", granted automatically to roles that can already manage PublishRank settings.
* **404 Monitor:** each missing address now shows its likely cause (extra characters or punctuation in the link, wrong letter case, moved page, old date-based address, unpublished or trashed post, missing or moved media file, page number past the end, probe for a file that never existed) and, where the cause is certain, the exact destination. A new "Causes & broken links" tab summarises causes, lists pages on your own site that link to missing addresses (with "Edit linking page"), and can redirect every address with an exact fix in one step. Every referring page is recorded (host and path only, no IP address) and follows the existing retention setting.
* **Fixed: a missing file under uploads could show the home page with status 200** (a "soft 404") or redirect to the same missing address with a trailing slash. It now answers 404 unless a redirect exists.
* **Bulk SEO Editor rebuilt** (Publisher Toolkit). Edit SEO title, meta description, robots, canonical and focus keyword inline for many items, or set one value on selected rows. Filter by content type, status, category and by problems: missing titles or descriptions, duplicate titles or descriptions, over-long titles or descriptions, noindex, custom canonical. Every change goes through a review screen (before/after) and is validated; nothing is saved until you confirm. Changes edited by someone else after your review are skipped, not overwritten. A new Change history tab can undo any batch (fields edited again since are kept).
* **CSV export and import** for SEO fields, with the same review step; spreadsheet formulas are neutralised on export.
* **Fixed: bulk "noindex" in the Publisher Toolkit cleared the robots setting** instead of saving it.
* **Video sitemap:** YouTube and Vimeo videos added with the block editor's Embed block or pasted as a link on their own line are now found (previously only iframes and HTML5 video). YouTube's own thumbnail is used when the post has none. Videos without any thumbnail are left out instead of guessed, and no publication date is claimed for third-party videos.
* **Editor:** the score card's "Full report" link opens Article Intelligence in the PublishRank SEO sidebar.
* **Accessibility:** help icons, chart period buttons and small link buttons now meet the 24 px minimum target size.
* **Responsive design:** breakpoints consolidated to 360, 430, 600, 782, 960, 1024, 1280 and 1440 px across all 45 stylesheets; tables scroll inside their card instead of widening the page (Redirects on phones); image-size and field grids fit the 280 px editor sidebar; shared focus, touch-size, reduced-motion and high-contrast rules for every PublishRank screen.

= 2.26.0 =
* **New: Schema Studio** (PublishRank → Schema Studio). Build structured data from templates for 246 catalogued Schema.org types (website and publishing, organisations, healthcare, e-commerce, education, food and hospitality, events, property and services, jobs, media, navigation), each checked against the current Schema.org vocabulary. Every property can be a fixed value or a dynamic field (post title, excerpt, featured image, author, dates, canonical URL, site identity, Local SEO business data, WooCommerce price/stock/rating/brand, custom fields, Advanced Custom Fields fields, taxonomies and term meta) chosen from a menu, with no PHP. Templates can be created, edited, duplicated, deleted, set as default, assigned to post types, taxonomies, archives, the front page, individual items or Local SEO business categories, prioritised, merged into the matching built-in entity or added as a new one, exported and imported. Editors can switch templates on or off per post. Built-in templates ship switched off, so existing output never changes until you enable one.
* **Schema Studio editor:** searchable, grouped property directory taken from the official Schema.org vocabulary (with expected types and descriptions), required/recommended markers, nested objects and arrays, live JSON-LD preview against a real page with your unsaved template, a visual graph of how entities reference each other, revisions with restore, and a "Discard changes" control.
* **Schema diagnostics:** checks any page or pasted JSON-LD for JSON syntax, unknown types and properties, wrong value types, invalid URLs and dates, empty values, invalid nesting, duplicate or conflicting entities (including WooCommerce and third-party plugin markup), missing references and disconnected entities. Schema.org validity is reported separately from Google's documented rich-result requirements, with links to Google's Rich Results Test and the Schema Markup Validator.
* **Course, event and other non-article templates** can replace the built-in article markup on the pages they apply to, and become the WebPage's main entity.
* **Local SEO: multiple locations.** Add up to 50 branches, each with its own page, business type, address, phone, email, coordinates, image and opening hours. Each branch gets its own LocalBusiness entity with a stable @id and parentOrganization; the main business lists its branches. A live preview (desktop and mobile) shows the business card, opening hours and the exact JSON-LD for your unsaved changes, with health checks.
* **Live previews:** the product editor's JSON-LD tab now includes WooCommerce's Product / ProductGroup markup exactly as the shop page prints it. The sign-in page designer has Desktop and Mobile views and shows "Remember Me" and the "Go to site" link as on the real page. The breadcrumb block shows the page's real parent pages.
* **Dashboard:** the trend line in the welcome panel now shows real publishing activity (articles published per day for the last 14 days) instead of a decorative line.
* **Fixed: charts could dip below zero** between data points (Analytics, Traffic Guard). Curves now stay between their data points.
* **Fixed: Arabic, Urdu and other non-Latin articles reported a word count of 0** in structured data and the Markdown/AI output, and were labelled with the site language. Word counts are now Unicode-aware and the article language is detected when no translation plugin sets it.
* **Fixed: heading checks** now flag an H1 inside the content, every skipped heading level, empty headings and repeated headings.
* **Fixed: sitemaps** listed WooCommerce cart, checkout and account pages, and left out the homepage when it shows latest posts.
* **Fixed: WooCommerce product markup** HTML-escaped "&" inside variant URLs, listed every colour/size on the product group, and named the default "Uncategorized" category. Search and archive pages no longer print empty descriptions in structured data.
* **Fixed: the structured-data checker** reported service offers without a price and branch references as errors.
* **Fixed (WordPress 7.1 / PHP 8.4):** a sign-in "too quick" false positive and PHP 8.4 deprecation notices.
* Shared design-system styles are now loaded on every PublishRank screen; Schema Studio uses the same header and workspace navigation as other screens.
* **Fixed: on a brand-new site the setup wizard's "Private login address" was not saved.** The wizard said "Security saved" but the normal sign-in page stayed open and the new address returned "not found". The address now saves on first install (wizard, Settings and settings import) and switches on with the usual 10-minute safety window.
* **Fixed: the setup wizard's homepage title help text** said the title was shared with the WordPress Site Title. They have been managed separately since 2.25.2; the text now says so.
* **Phones:** the "More tools" list in PublishRank's navigation starts collapsed, so each screen's own content is visible without scrolling past about 40 links.
* **Arabic and Urdu posts:** the WebPage structured data node now uses the post's detected content language, matching its Article node, instead of the site language.
* **Setup wizard: confirm the new sign-in address.** A new private sign-in address has a 10-minute safety window and reverts unless confirmed. The wizard's Review step and completion screen now say so and offer **I have saved it — keep this address**; previously the address could silently revert after setup.
* **Hidden admin addresses:** opening a hidden /wp-admin/ address while signed out no longer logs a PHP deprecation notice for print_emoji_styles.
* **Accessibility:** form fields on Schema, Robots.txt, AI files (llms.txt), IndexNow, Baidu, Site verification, Mastodon, Access Shield, Publisher Toolkit and Newsroom screens now have accessible names for screen readers.

= 2.25.4 =
* **Fixed: the optional Attachments sitemap listed raw image file addresses as pages.** It now lists the published, indexable page each image is attached to, with the image nested inside (Google's image sitemap format, up to 1,000 images per page). Attachment pages redirect to the file, so they are never listed, and images with no page to belong to are left out. If you turned this sitemap on, existing cached files refresh on the next rebuild; to refresh immediately run `wp publishrank sitemap clear-cache`.

= 2.25.3 =
* **Fixed: the Posts page was treated as the homepage.** On a site with a static front page and a separate Posts page, the blog index received the homepage title and description and a canonical pointing at the site root, which could remove it from Google. The homepage values now apply to the homepage only; the Posts page uses its own SEO title, description, robots setting and canonical (its permalink). Hreflang, site navigation and site-connection output follow the same rule.
* **Fixed: page 2 and later of the homepage and Posts page** now canonicalise to themselves instead of to page 1.
* **Site name used consistently.** The Site name now also feeds the `%%sitename%%` title variable and the page-type description fallback, so titles, structured data and og:site_name agree. It is translatable with WPML and Polylang.
* **Site name checks in the SEO Inspector and schema validator.** On the homepage: missing WebSite markup, WebSite name differing from og:site_name or from the publisher name, and a homepage title that is only the site name. For WebSite markup everywhere: a url that is not the domain root, a very long name, and an alternate name that repeats the name.
* 404 pages no longer print a canonical link.

= 2.25.2 =
* **Site name and homepage title are now managed separately.** Settings > Identity has a new "How your homepage appears in Google" block: **Site name** (the line above the URL in Google results), **Alternative site names** (optional abbreviations or variants) and **Homepage title link** (the blue link below the URL, which is the homepage title tag). The site name is written to the WebSite `name` and `alternateName` in structured data and to `og:site_name`; it falls back to your WordPress Site Title when left empty.
* Fixed: the homepage SEO title was kept in sync with the WordPress Site Title, so changing one overwrote the other. The homepage title is no longer part of that sync; the value you have now is kept as it is.

= 2.25.1 =
* **Traffic Guard rebuilt.** New overview with blocked and suspicious traffic, top countries and IPs, hourly timeline and anomaly alert; Monitor mode (log what would be blocked) and Enforce mode; protection levels (off, low, balanced, strict); a rule builder with up to 10 conditions per rule (IP, country, path, query, user agent, referrer, method, bot type), AND/OR matching, priorities, actions (block, temporary block, allow, log) and a test mode that records matches without acting; temporary IP blocks that expire on their own; configurable rate limiting; bot classification with DNS-verified search crawlers that are never blocked; a searchable, filterable, paginated event log with date ranges, CSV export, event references shown on the block page and false-positive reporting; per-rule hit statistics; a rule tester that explains every decision step by step.
* **Country database.** All 249 ISO 3166-1 countries with names, alpha-2, alpha-3 and numeric codes, and a searchable multi-select country picker (type a name or a code, paste a list) in Traffic Guard and Access Shield. Country data is taken only from trusted sources (a server GeoIP module, a CDN header from a trusted proxy, or a developer lookup filter) — never from the browser. When a visitor's country is unknown they are allowed by default.
* **FAQ block.** A native editor block with accordion or list layouts, drag-and-drop and button reordering, duplication, bulk editing, starter templates, icons, separators, colours, spacing, typography, style presets (Boxed, Minimal, Bold), optional search box and expand/collapse-all controls, keyboard and screen-reader support, and a visitor preview inside the editor. Reusable FAQ collections with categories, duplication and JSON import/export, usable from the block or `[publishrank_faq collection="ID"]`. FAQPage structured data uses exactly the questions on the page, never repeats a question and is printed once per page.
* **SEO Inspector.** Preview any page of your site as a search result and a social card, check title, description, canonical, robots, headings and language, and validate every JSON-LD entity against documented required and recommended properties (Article family, Product, Offer, Review, Event, Recipe, JobPosting, Course, VideoObject, LocalBusiness, Organization, FAQPage, BreadcrumbList and more). Paste JSON-LD or HTML to check it before publishing. "Inspect SEO" in the toolbar opens it for the page you are viewing. The editor's live preview uses the same checks.
* **Custom schema.** A "Custom schema (JSON-LD)" block in the schema library accepts one schema.org object, checks it (valid JSON, a real @type, https URLs, no markup, no @graph, no duplicate site-wide types) and adds it to the page graph only when it passes.
* **Source Directory.** Keep your newsroom's own list of sources (name, address, description, category, logo, editorial classification, priority, internal notes, active or inactive) with search, filters, sorting, usage counts and JSON import/export. A "Sources" panel in the block editor shows which links in the article are in the directory, warns about sources you marked "Use with caution" or "Do not cite", flags links that are not listed, suggests listed sources for the article and inserts a link only when you click. The Classic editor gets a "Sources in this article" box. Classifications are your own labels — PublishRank never marks a source as verified and never changes content on its own.
* **Sign-in page designer** in Access Shield: logo, colours, background image with darkening, form position, corner radius, typeface, heading, welcome message, footer note, and options to hide the "Go to site" link and language switcher, with a live preview and a contrast warning. Form fields and protections are untouched.
* **Notifications.** An update notice (from WordPress.org, or announced on the PublishRank website) that can be dismissed per version; a pulsing live dot on the PublishRank menu, the News & What's New screen and the toolbar when there is unread news, an announcement or an update. Notices keep their warning or error colour instead of always showing as success.
* **Question-mark help icons** replace the "i" information icons everywhere in PublishRank.
* **Identity.** Access Shield is described as PublishRank's own module throughout; options from other login plugins are no longer read during import.
* Fixed: the Traffic Guard probe pattern failed to compile on some paths; FAQ answers could keep the text of a removed script tag.
* Security: the private sign-in address was printed in the page-preloading rules of public pages when Access Shield's private address was on; it is now only included for signed-in users.
* Access Shield's request firewall no longer blocks ordinary searches containing the words "union select" (a payload such as column lists, NULL or "… FROM" is still required), and its blocks now appear in Traffic Guard's event log with a reference number shown to the visitor.
* "Version X is available" announcements for a version you already run are no longer shown or counted as unread.
* The FAQ collection tools no longer appear inside the notification list; the event-log filters in Traffic Guard are aligned.
* Trend lines in summary cards (Analytics, Traffic Guard) no longer overlap the comparison text; the readme now points to the guides that ship in `docs/release-2.25.1/`.

= 2.25.0 =
* **Theme masking, Maximum level.** Theme identifiers are rewritten in page HTML and in the theme's served CSS and JavaScript; theme credits and source-map references are removed and version strings become content hashes. A fingerprint scanner rates each page Protected, Partial or Review. Tested on Astra, Astra child, GeneratePress, Kadence, Blocksy, Neve, OceanWP, Hello Elementor and Twenty Twenty-Five.
* **Feature access rules.** Administrators choose which roles and individual users can use each PublishRank feature; administrators always keep full access.
* **Logo sync.** The PublishRank logo syncs with the WordPress Site Logo and Site Icon, alongside site title, tagline and description.
* **Access Shield live verification.** Probes the site the way an anonymous visitor would (private login, user enumeration, XML-RPC, headers, exposed files, PHP in uploads, brute-force lockout, accounts and two-factor) and produces a signed, tamper-evident report. Admin screen, REST (`/publishrank/v1/shield/verify`) and `wp publishrank shield verify` / `verify-report`.
* **Account protection for privileged roles.** Minimum length and strength rules, optional breached-password check (k-anonymity, see External Services), a limit on simultaneous sign-ins and sign-out after inactivity.
* **Publishing Desk.** Live duplicate-headline warning in the block and Classic editors, missed-schedule detection with automatic publishing, a Freshness column, Google News diagnostics and publishing velocity.
* **Advanced SEO & trust checks.** Fifteen new checks join the single article score (snippet readiness, outdated years, echoed descriptions, weak alt text, empty or unsafe affiliate links, attribution, mixed content and more).
* **News & What's New.** A new screen, dashboard card and dismissible notices with official announcements and release notes from the PublishRank website, read/unread per user, cached with ETag support, and the bundled changelog as fallback. Never installs anything.
* **Large-site performance.** Sitemap shards rebuild individually (verified on 200,000 posts: each URL exactly once, only the changed 50,000-URL shard rebuilt). Small settings load in one query per prefix when no persistent object cache exists (about 96 plugin queries per page down to 2–6 on the test site). Configuration-history snapshots are read only on admin screens.
* **Fixes.** Access Shield self-tests no longer add simulated attacks to the security log; WooCommerce feed test corrected.

= 2.24.0 =
* **WooCommerce SEO, rebuilt.** Always visible in the PublishRank menu (and under WooCommerce), with its own switch on the Features page and a tabbed screen: overview, product data, shipping & returns, templates, store rules, product audit, Merchant feed and preview. The setup wizard no longer blocks it.
* **Richer Google product data.** Checked barcodes (GTIN-8/12/13/14 with check digit), part numbers, brand, condition, colour, size, material, pattern, weight, shipping cost and delivery times, return policy. Variable products become a ProductGroup with one entry per variation; shop and category pages list their products.
* **"PublishRank SEO" product tab** with barcode status, part number, brand, condition, Google category, five campaign labels and "leave out of feed"; a part-number field on each variation; a live product score.
* **Product and category templates** using title, price, brand, SKU, category and stock.
* **Store rules.** Optionally hide sold-out products from Google and the sitemap; a product moved to the bin redirects to its category, and the redirect is removed when it is restored.
* **Product audit** scored out of 100 with filters, search and CSV export. **Merchant Center / Meta catalogue feed** protected by a secret key. REST endpoints and `wp publishrank woo` commands.
* **Real visitor analytics.** A cookie-free first-party tracker (IP addresses not stored, pseudonymous daily-rotating visitor codes, Do Not Track honoured, bots excluded) with brand-coloured charts: visitors, page views, visits, time on site, engagement, pages per visit, traffic sources (search engines incl. Bing/DuckDuckGo, social, AI assistants, email, campaigns), world map, devices, browsers, weekday/hour heatmap, live visitors, 12-month growth and CSV export. Search Console clicks, impressions, CTR, position, top searches and top pages sit next to real search visits.
* **Access Shield analytics.** Login activity over time, successful / failed / blocked / two-factor counts with period comparison, event breakdown, attacks by country, sign-in methods, most targeted usernames, top attacking IPs, recent activity and an attack heatmap.
* **Theme SEO & masking.** Removes duplicate titles, descriptions, canonicals, robots, Open Graph/X tags, keywords and structured data printed by themes or other plugins (only kinds PublishRank already prints), switches off SEO features of popular themes, and can hide the theme: theme files served from a neutral address, theme names removed from classes, IDs, generator tags and style.css. Includes a before/after page scan.
* **Dashboard fixed.** The screen crashed on a removed 404 log call and a removed login constant.
* **WP Private Login removed.** Its settings are carried into Access Shield, which now owns the private login address.


= 2.23.0 =
* Access Shield, AI search visibility (crawler control, verified bot log, Markdown delivery, citation tracker), Schema Library (18 extra types), 404 Monitor v2, Redirect Engine v2, Newsroom v2, verified large-site sitemaps, advanced RSS and JSON Feed, Notification Center, 12-page Site Navigation, granular roles and permissions, multisite-safe install and opt-in data removal. See changelog.txt.

= 2.21.0 =
* **404 Monitor screen.** Turn recording on or off right on the screen (same switch as Features), clear messages when the list is empty or a filter matches nothing, readable visitor badges (Browser, Mobile, Crawler), last and first seen in one column, the referring site's name, a one-line redirect form that needs a target, a confirmation before clearing the whole log, and creating a redirect now clears that address for every visitor type.
* **Movable SEO editor window.** Open the SEO fields, live previews and analysis in one floating window in the block and classic editors. Drag it by its title bar (mouse, touch or arrow keys), resize it, snap it to the left or right, minimize it, and it reopens where you left it. On phones it becomes a bottom sheet. It uses the same fields as the editor, so nothing is saved twice.
* **One SEO score everywhere.** The editor panel, toolbar badge, post list column, SEO Score page, Insights and scheduled audits now read the same score, so a post never shows two different numbers.
* **RSS Feeds screen.** Add author, publisher, category, copyright and custom attribution lines to feed items (with a live preview), publish a recent-news feed at /feed/news/, set the item limit, print feed discovery links only when the theme does not, and send an optional cache header. Every feed can be validated and previewed the way a feed reader shows it. Feed titles no longer repeat the site name ("Daily Beacon | Daily Beacon").
* **Site Navigation SEO.** Mark your important pages (About, Contact, Services, editorial policy, legal pages and more), see for each one whether it is published, indexable, in the sitemap, linked from a menu and from other pages, and has a self canonical and description. The homepage describes them as a SiteNavigationElement list. Shows breadcrumb trails and orphaned content. It cannot force sitelinks; the screen says so.
* **WooCommerce SEO** (only when WooCommerce is active). Product pages are no longer marked up as news articles; WooCommerce's Product schema is linked to the PublishRank graph (one breadcrumb, seller is your organization, brand, condition, gallery images); og:type product with price, currency, availability, SKU and brand; cart, checkout, account pages, sorted or filtered shop listings and hidden products are noindex; products get their own sitemap without hidden products. A product audit and search-result preview show what is missing. While WooCommerce shows its "coming soon" screen to visitors, those pages are noindex and carry no product schema or product Open Graph tags.
* **Redirects.** Import redirects from CSV (PublishRank, Yoast SEO Premium, Rank Math and Redirection exports are recognised), export all rules as CSV, delete several at once, and trace an address to see every hop, chains and loops. Regex redirects now pass captured parts ($1, $2 ...) to the new address.
* **Arabic and Urdu analysis.** The SEO analysis detects English, Arabic and Urdu. Arabic-script text is normalised (diacritics, tatweel, letter variants) and lightly stemmed, so a focus keyword matches with or without "ال" or plural endings. Arabic and Urdu use their own sentence marks, connective words and sentence-length limits; English formulas (Flesch, passive voice) are no longer applied to other languages.
* **Inclusive language (optional).** English suggestions with an explanation and alternatives, configurable rules, and a Dismiss button for each post. It never changes your text and does not affect the score.
* **Classic Editor tip.** An optional, dismissible notice explains that the movable SEO window also works in the Classic Editor. PublishRank never installs or activates other plugins.
* **Setup Wizard logo preview.** Choosing a logo or image from the Media Library shows the preview immediately, saves the image ID and keeps the preview after reload.
* **Private Login.** Settings carried over from older sign-in address plugins are read through a separate migration step and are no longer deleted when another plugin still uses them.
* **Fixes.** Sitemaps added by integrations (bbPress forums, podcasts, Web Stories, products) are now listed and served instead of returning 404. Automatic descriptions keep a space between a heading and the following text. Table headers on newer PublishRank screens are readable, and date fields no longer overflow narrow cards.

= 2.20.20 =
* **Local SEO for every kind of business.** 134 business types across 14 niches, including new Education & child care and Public services & media groups, hospitals, doctors, notaries, ATMs, vacation rentals, ice cream shops, shopping centres, libraries and more.
* **Fields for each business type.** Restaurants get cuisine, menu and reservations; hotels get check-in and check-out, rooms, official star rating and pets; clinics, dentists, pharmacies and vets get medical specialties and new-patient status; banks get a fees page; shops and car dealers get brands; venues get capacity and free entry. They appear only for the types schema.org defines them on.
* **Richer, valid LocalBusiness schema.** Opening hours are published as OpeningHoursSpecification, with holiday and special hours; services become an OfferCatalog; amenities, languages, areas served, payment methods, currencies, booking link (ReserveAction), legal name, founding date, tax ID, logo and photo are supported. Service-area businesses can hide their street address, map and coordinates.
* **Schema fixes.** Veterinary care and schools are now typed with LocalBusiness so hours and price range are valid; Funeral home (not a schema.org type) is published as LocalBusiness with a matching additionalType; the deprecated branchOf link is replaced by parentOrganization. Every type is checked against the schema.org vocabulary.
* **Redesigned Local SEO screen.** Card sections that match the Setup Wizard, a Schema health checklist based on Google's guidelines, a live JSON-LD preview with copy, one-click hour presets and links to Google's Rich Results Test and the Schema.org validator. Works on phones.
* The Setup Wizard no longer erases the extra Local SEO details when it saves.

= 2.20.19 =
* **Mastodon works end to end.** Posts you opt in to sharing from the editor are now shared reliably (the choice was read before it was saved), "Share again now" really posts again, the server field accepts a plain address like mastodon.social, and the access token is never printed back into the page. The status only says Connected once Mastodon accepts the token, and failed checks explain what to fix.
* **New Mastodon screen.** A clear status bar and five numbered steps: connect your account, verify your profile, choose what to share, write the post, and review authors and recent shares. Works on phones.
* **Editor in PublishRank colors.** The SEO fields, tabs, buttons, checkboxes, help icons and analysis in the block and classic editors now use the PublishRank crimson palette instead of WordPress blue.
* **Clearer Sitemap Hub.** The full sitemap address is shown and can be copied or opened in one click, and a new Sitemap files list shows every file search engines will read. Navigation scrolls to the current screen on phones.
* **Private Login.** The custom sign-in address module has been rebuilt under its own PublishRank name, screen and settings. Existing sign-in addresses and redirect settings carry over automatically, and the old settings link forwards to the new screen. Emergency switch: `define( 'PUBLISHRANK_DISABLE_PRIVATE_LOGIN', true );`.

= 2.20.18 =
* **Editor layout fixed.** Block editor: the SEO fields no longer float over the article. They now sit inside the PublishRank sidebar under the SEO analysis (tabbed: Published values, Search appearance, Article context, Social sharing, ...) and go back to the Meta Boxes area at the bottom when the sidebar is closed. Classic editor: the section tabs have their own row under the "PublishRank SEO fields" header, so the title, move and collapse buttons no longer get squeezed; on phones the tabs scroll in one line and the "What will be published" table stacks.
* **SEO panel shows the real description.** When no meta description is written, the score panel and the analysis now count the automatic description PublishRank publishes (marked "auto") instead of reporting 0/160 and a missing description.
* **No duplicate site description.** The site description is now used only on the home page. It is no longer appended to the fallback description of posts, pages and archives, and the "use the publication-wide description everywhere" option was replaced by "leave the description out". Duplicate meta / og / twitter description tags printed by a theme next to PublishRank's own are removed.
* **Preload and prefetch work on the live site.** The featured image of articles and pages is preloaded at high priority (with srcset) and never lazy-loaded; same-site article links are prefetched on hover or tap with Speculation Rules (configures core speculative loading on WordPress 6.8+); CDN and media hosts get preconnect, video and API hosts dns-prefetch. A filter no longer strips the configured hosts. Each part can be switched off under Settings > Infrastructure, speed and syndication.
* **Syndication works.** The Canonical URL field now accepts the original article on another site (it was silently dropped before), and the canonical, og:url and feed link follow it. RSS items carry the featured image (media:content and in the item) and a "The post ... appeared first on ..." source line; the source line was never added before because of a wrong check.
* **Canonical on local sites.** Sites running on localhost, 127.0.0.1 or *.local no longer show "/" as the canonical URL.

= 2.20.17 =
* **Movable SEO fields panel.** All SEO fields now open in a panel you can drag anywhere on the screen, with a button for each section (Search appearance, Social sharing, Article details, Indexing, Schema). Block editor: it appears on its own and minimizes to a small bar. Classic editor: use the move button in the SEO fields bar to float it. Position and open/closed state are remembered.

= 2.20.16 =
* **SEO fields are now at your fingertips.** Classic editor: the SEO Overrides, Schema Selection and Multilingual boxes are no longer buried in the footer; they sit in a tabbed "PublishRank SEO fields" bar directly under the title (Search appearance, Social sharing, Article details, Indexing, Schema). Block editor: the same fields now live inside the PublishRank sidebar below the SEO analysis. Click any "Fix" item in the analysis to jump straight to its field.
* **Values no longer get lost.** Edits made in the SEO fields now mark the block editor post as changed, so Update always saves them. The old duplicate title/description fields in the sidebar (which could overwrite what you typed in the footer box) are gone. Unsaved SEO field values are backed up in the browser and restored after a reload. SEO meta is now available to custom post types that did not support custom fields, and the cornerstone flag can no longer be reset by another box on the page.
* **Fixes.** Removed a stray closing tag in the SEO Overrides box, schema detail panels (Video, FAQ, Event...) work wherever the box is placed, the sidebar is available even when the SEO score analysis is switched off, and SEO title and meta description show live length counters in both editors.

= 2.20.15 =
* **SEO Analysis moved to the top of the editor.** The panel no longer floats over the bottom corner of your writing. In the block editor a live score badge now sits in the top toolbar next to Publish; it changes color and number as you write. Click it to open the PublishRank SEO sidebar, where the full analysis (score, metrics, focus keyword, items to fix with one-click Fix buttons) is docked at the top, followed by the SEO title and meta description.
* **Dock or pop out — your choice.** A new button in the panel header pops the analysis out into a draggable floating panel and docks it back. Your choice is remembered.
* **Classic editor.** The analysis is docked in the right column directly under the Publish box, so Publish is never pushed out of view.
* **Faster access.** Open the analysis from the score badge, the editor Options menu, or the command palette (Ctrl/Cmd + K → "Open PublishRank SEO analysis"). The sidebar opens by itself the first time so writers find it.

= 2.20.14 =
* **Graph scan no longer reloads in a loop.** The Content Graph scan now runs inside the page with a live progress bar and Pause, Resume and Cancel buttons instead of reloading the screen after every batch. It starts only when you press Run graph scan, never just because a paused scan exists, and it stops on errors, expired sessions, or when a batch makes no progress. Without JavaScript, Resume graph scan processes one batch per click.
* **Scan progress survives cache evictions.** Scan progress is kept in a transient plus a backup option, so an evicted transient can no longer silently lose or restart a scan.
* **Help icons rebuilt.** Each setting gets one icon with its own explanation (the most specific match wins), icons no longer double up beside the same setting, and the popover is no longer clipped by cards or tables. It supports keyboard, screen readers, touch, Escape and click-outside to close.
* **Features grouped by purpose.** The Features screen groups cards by purpose; bbPress and BuddyPress stay at the very bottom, and the settings link is now labelled Configure. Failed or mismatched toggles are reported as errors instead of success.
* **Sitemap Hub.** Off-by-default content types (attachment pages) now explain why, and the instant-save switches report server-side failures or unchanged values instead of a false success.
* **General Settings.** The unsaved-changes warning now ignores values adjusted by other scripts at load, notices list changes made with add/remove buttons, never stays disabled after a cancelled save, and blocks duplicate submissions.
* **Navigation.** The Internal Links submenu is now labelled Content Graph to match its page title, sidebar and dashboard card.
= 2.20.13 =
* **Breadcrumbs block with live preview and color pickers.** The PublishRank Breadcrumbs block now has its own settings in the editor sidebar: a visual picker for the Arrows, Minimal, Steps and Pills looks (plus Plain, Chips, Bar and Underline), a built-in color picker for text, links, background and accent, size, position and separator. The preview in the editor updates as you change anything and uses the post's real title and first category. Anything left on "Site default" follows PublishRank → Breadcrumbs.
* **Horizontal position in pixels.** A slider (-400 to 400 px) moves the trail from left to right; the shortcode uses `offset="40"`. It is ignored on small phones so the page never scrolls sideways.
* **Live designer on PublishRank → Breadcrumbs.** The settings screen now shows a gallery of every look (Arrows, Minimal, Steps and Pills as in the Daily UI #056 design, plus Plain, Chips, Bar and Underline) and a live preview that uses the same markup and stylesheet as the site. It changes instantly with the look, size, position, horizontal position in pixels, separator, icons and colors.
* **Color pickers.** Text, link, background and a new accent color use the built-in WordPress color picker on the settings screen and in the block.
* **Optional crumb icons.** Home, folder and page icons for the Arrows, Minimal, Pills, Chips, Bar and Plain looks (a site setting, a block toggle and `icons="1"` in the shortcode). Choosing Minimal or Pills brings the separator used in the reference design.
* **Site-wide defaults for the new options.** Accent color, horizontal position and icons are included in Import / Export and in change snapshots; the block and shortcode can override them per page.
* **Same options in the shortcode.** `[publishrank_breadcrumbs look="arrows" accent="#c9184a" link="#590d22"]` accepts look, size, align, separator, text, link, bg and accent (colors as #hex).
* The structured data (BreadcrumbList) is unchanged: it is still built from the same trail as the visible breadcrumbs.

= 2.20.10 =
* **Private Login emergency switch.** Add `define( 'PUBLISHRANK_DISABLE_PRIVATE_LOGIN', true );` to wp-config.php to restore the standard WordPress login at once if you are ever locked out. The Private Login screen explains when this is active.
* **Safer Private Login.** The notice-dismiss request now requires the "manage options" capability and accepts only the notices Private Login actually shows. The multisite network settings read their fields safely and use the same address check as the rest of the plugin.
* **New installs keep the standard login until you confirm.** Private Login now waits until you save the Security step (or the Private Login screen) so the login never moves before you have seen the new address. Sites that already used Private Login are not changed.
* **See and copy the new login address.** The Security step shows the exact address, updates it as you type, and has a Copy address button.
* **Login address in Import / Export.** The private login address and blocked-visitor redirect are now exported and imported, with the same validation as the settings screens. The on/off switch is deliberately not imported, so a settings file can never hide the login on a site that has not set it up.
* **Translations.** The translation template now lists every translatable string, and the Urdu translation covers the Private Login and Security step text.
* **Direct-access guards** added to two files that lacked them.
* **Faster setup wizard.** The wizard checks required fields once per request instead of repeatedly.
* **One version source.** The version number is read from the plugin header. The reviewable `src/assets` copies are synchronised with `assets`.
* **Note on step numbers.** The Setup Wizard now has nine steps, with Security at step 8 and the final Ready step at step 9. A bookmarked `&step=8` link opens Security.

= 2.20.9 =
* **Private Login in the Setup Wizard.** New "Security" step with a required private login address and an optional redirect for blocked visitors. The address is checked against reserved WordPress names before it is saved.
* **Private Login in General Settings.** A new Private Login card edits the same two options with the same validation.
* **Save & exit.** Once every required field (*) is filled in, the wizard unlocks and "Save & exit" saves the current step and leaves. Setup is marked complete, so PublishRank screens stay unlocked and the reminder disappears. Later steps can still be edited from the Setup Wizard.
* **Readable Private Login banner.** Text and links on the dark red banner are now always white, whatever other admin styles apply.

= 2.20.8 =
* **Separate social titles and descriptions.** The editor's Social sharing section now has Facebook, X and Mastodon fields. X cards use the X fields, then the Facebook fields, then the automatic text. The Mastodon fields replace {title} and {excerpt} in the post PublishRank shares to Mastodon. Blank fields stay automatic: the post title with the site name, and the post description. All fields support %%variables%% and are available in the REST API; SEO-plugin imports now carry X titles and descriptions across.

= 2.20.7 =
* **Mastodon author verification.** Every author can now verify their own Mastodon profile. Author pages publish a rel="me" link to the author's Mastodon profile; the WordPress profile screen shows a copy-ready author page address, and a "Check verification" button asks the author's Mastodon server whether the green check is showing. PublishRank → Mastodon lists all authors with their profile, author page and status. Switch it off under "Credit authors".
* **Rate PublishRank.** A "Rate on WordPress.org" link on the Plugins screen and a notice on PublishRank screens. A dismissed notice returns after five minutes (filter: publishrank_rate_notice_interval) until the administrator rates the plugin or chooses "I already rated it".

= 2.20.6 =
* **Google-style homepage preview in the Setup Wizard.** Step 5 now shows how the homepage will look in Google (site name, URL, title and description) with a Desktop and Mobile view. It updates as the publisher types, resolves the real %%variables%%, uses the title separator currently selected (even before saving) and applies the same fallbacks as the live site: homepage description, then the front page's own SEO description, then the publication description.
* **Plain-language hints under the preview.** Warns when the title is likely to be shortened, when the description is missing, too long or very short, and says which source the description is taken from when the homepage field is empty.
* The preview is read-only (administrators with setup access only), saves nothing and does not change any stored option or the HTML the site outputs.

= 2.20.5 =
* **Homepage title and description are now written by the publisher, not templated.** The Setup Wizard's Homepage SEO title field shows an example placeholder (site title, separator, short description) that is never saved, and its help text explains that the field is plain text with optional variables.
* **Dedicated homepage meta description.** WordPress has no excerpt for the homepage, so the Homepage meta description field is now explained as the dedicated description used for search results and social previews, with an example placeholder, a plain-language fallback note and a live 120 to 160 character guide.
* No option names, saved values or output logic changed; existing homepage settings keep working.

= 2.20.4 =
* **Mastodon connection UX and resilience.** Clarified server, token, profile, message and sharing settings. The encrypted saved token is hidden by default and can be revealed by an administrator with an accessible eye control. Failed verification no longer deletes a saved token; status sharing now requires a Mastodon status ID and records successful private posts even when the server omits a public URL.
* **Mastodon media readiness.** Allow additional time for asynchronous featured-image processing before reporting that a share should be retried.

= 2.20.3 =
* **Mastodon verification helper.** Added a generated, copyable `<link rel="me">` head snippet, with live updates from the profile URL field, plus clearer official verification steps.
* **Private Login visual refresh.** Improved branded login and redirect URL controls, contrast, keyboard focus and small-screen layout.
= 2.20.2 =
* **Mastodon site verification made easier.** Added a copy-ready Website URL field and clearer steps for the reciprocal rel="me" verification flow. Mastodon does not issue a separate one-time site-verification code.

= 2.20.1 =
* **New: Private Login module spotlight.** The module now carries a first-visit New badge in the PublishRank menu and dashboard; its dedicated settings screen remains separate from WordPress Settings.
* **Migration & Portability contrast and mobile layout.** Improved heading contrast and touch-friendly responsive controls.
= 2.20.0 =
* Added PublishRank Private Login: custom login URL, handling for wp-login.php, wp-register.php and wp-admin requests, custom redirect URL, and multisite network defaults. Settings live on the dedicated PublishRank > Private Login page.

= 2.19.2 =
* **Fix: keyword fields stay in the PublishRank SEO box.** Focus keyword, secondary keyphrases, synonyms and related keyphrases no longer redirect editors to Gutenberg’s sidebar or appear in duplicate locations.
* **Fix: background field saving and live updates.** Keyword fields autosave through a scoped AJAX request, refresh the resolved automatic SEO summary in place, and update live SEO analysis without a full editor reload.

= 2.19.1 =
* Mastodon publishing upgrades: optionally attach featured images with their Media Library alt text, add per-post content warnings, and adapt text length to each server's configured limit.
* Dashboard styling consistency: the served admin theme now styles the site overview, sitemap URLs and configuration panels in the same card language as the workflow section.

= 2.19.0 =
* **New: Mastodon.** Verify your Mastodon profile with the green check (rel="me" on every page), credit authors with the fediverse:creator tag, and share posts to Mastodon automatically on publish or with a "Share now" button. Custom message format, hashtags from tags, visibility, per-post opt-out and a share history. Free.

= 2.18.4 =
* **Maintenance release.** Version markers and package metadata updated to 2.18.4; no functional changes.
= 2.18.3 =
* **News sitemap completeness for busy publications.** News candidates are scanned in bounded pages up to a larger safety ceiling, so noindex, password-protected, excluded, or malformed stories cannot crowd valid recent articles out of the sitemap.
* **News-site setup clarity.** The onboarding summary now reports the actual News sitemap post types.
* **Styled Migration & Portability workspace.** The import page now has detected-plugin cards, grouped controls, dry-run emphasis, upload guidance, rollback presentation, responsive layouts, and clearer export/preflight tools.
= 2.18.2 =
* **Smarter migration from Yoast, Rank Math, AIOSEO, SEOPress and The SEO Framework.** Title and description variables (e.g. Rank Math %title%, AIOSEO #site_title, SEOPress %%post_title%%) are converted to PublishRank variables; noindex and nofollow flags are combined correctly (Yoast "2 = index" no longer imported as a robots value); primary category and cornerstone/pillar flags are migrated; AIOSEO 4 data is read from its own table; The SEO Framework social fields are included.
* **Translation-aware JSON import/export.** Exports now include each post's language and translation URLs; imports match by full URL first and use the language to tell apart translations that share a slug.
* **Multilingual fixes.** Language tags follow BCP 47 (zh-Hans-CN, es-419, sr-Latn); sitemaps add an x-default link to the default-language translation; TranslatePress and Weglot current language detected; invalid alternate URLs dropped; new publishrank_hreflang_alternates filter.
* **Fix:** the Migration & Portability screen caused a fatal error (missing Branding class import).

= 2.18.1 =
* **Broad multilingual SEO catalog.** Locale-specific SEO title, description, focus keyword, Open Graph and robots overrides now cover major LTR and RTL languages, including Urdu, Arabic, Persian, Hebrew, Bengali, Hindi, Chinese, Japanese, Korean, European languages and Southeast Asian languages. WPML, Polylang and custom hreflang locales are merged automatically.
= 2.17.0 =
* **SEO Analysis 3.0: focus-keyword scoring restored.** The live analysis now scores the focus keyword in the title, meta description, URL slug, opening paragraph, subheadings, image alt text, body density (0.5–3%) and distribution across the article. Plural/singular variants are matched.

= 2.16.0 =
* **Job Posting pages.** New "Job Posting" schema type with fields for hiring organization (name, website, logo), closing date, employment type, address or fully remote (with applicant country), salary range, currency and period, job reference and direct apply. The title is the job title and the post content the description. Markup is only output when the required details are complete, and stops automatically after the closing date.
* **Automatic sitewide broken-link checker.** Link Intelligence can now check every published article daily or weekly in the background (optionally including external links), and re-checks an article's internal links as soon as it is published or updated. Shows when the last full check finished.
* **Better multi-language support (Polylang and WPML).** Sitemaps list each article's translations (hreflang links); article schema uses the article's own language and links its translations (workTranslation); publication name, descriptions, title templates and separators can be translated in Polylang Strings / WPML String Translation.
* **Localized SEO handling.** Each post can store language-specific SEO title, meta description, focus keyword, Open Graph title/description/image and robots directives. PublishRank selects the current language first, then its base language, then the normal post SEO value. The built-in catalog covers major LTR and RTL languages including English, Urdu, Arabic, Persian, Hebrew, Bengali, Hindi, Chinese, Japanese, Korean, German, Spanish, French, Portuguese, Italian, Dutch, Russian, Turkish, Ukrainian, Vietnamese, Indonesian and more. Any valid locale supplied by WPML, Polylang or the hreflang map is also accepted.
* An Urdu translation of the PublishRank interface is included. Set the WordPress site language to Urdu (`ur`) or Urdu (Pakistan) (`ur_PK`) to use it; Urdu and all other RTL fields use the correct text direction.

== Upgrade Notice ==

= 3.2.0 =
Fixes "Sample" replacing custom names in Site Navigation and Article schema. Adds the Smart Coach, 75 schema templates, a 12-step Setup Wizard, automatic year and starter translations. Existing settings are kept.

= 3.0.0 =
New 2027 look, realigned navigation, breadcrumbs that no longer get cut off on phones, an upgraded FAQ block and two new blocks. Settings and saved values are kept; structured data output is unchanged.

= 2.28.0 =
Shorter admin menu and block-editor SEO panel, a new Minor edit option that keeps the Last updated date for typo fixes, and a fix for the read-only state of roles without SEO permission.

= 2.27.1 =
Fixes doubled toolbar icons after updating WordPress (seen on 7.2) when “Hide the WordPress version” is on.

= 2.27.0 =
Privacy and News sitemap release. Editing an old article no longer re-lists it in the News sitemap (the freshness window setting, up to seven days, is unchanged). Keyphrases are no longer printed in public keywords and PublishRank post meta is hidden from anonymous REST requests. Test on staging first.

= 2.26.2 =
Adds Edit SEO permission checks, a unified Classic Editor dock, image metadata and licence fields, search/social preview simulations, and the publishrank/v1 REST API; also improves REST privacy, analytics limits and schema handling. Review the release report and test on staging before production updates.
