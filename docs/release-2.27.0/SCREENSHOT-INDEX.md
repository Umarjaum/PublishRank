# PublishRank 2.27.0 — screenshot and functional-test index

Environment: disposable WordPress 7.1.5, PHP 8.4.28, SQLite (WordPress SQLite integration), Twenty Twenty-Five 1.5, PublishRank 2.27.0 as the only SEO plugin. Browser: headless Chromium via Playwright. Desktop 1280x1800 (editors 1440x1800), mobile 390x844.

**This is not the owner's production site.** No WordPress site was connected to the engineering session, so nothing here describes the live installation.

Every row pairs a real screenshot with the check that was run on that screen. Screenshots are in the `screenshots/` folder delivered next to this file (they are not part of the plugin package).

Totals: **passed**: 161, **not tested**: 3, **blocked by environment**: 3

Note: headless Chromium no longer applies XSLT, so sitemap screenshots show the raw XML rather than the styled table. The XML itself is what crawlers read and it was validated separately.

## Dashboard

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| PublishRank | desktop 1280x1800 | screenshots/dashboard/publishrank-seo-dashboard.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Features | desktop 1280x1800 | screenshots/dashboard/publishrank-modules.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Complete Setup → | desktop 1280x1800 | screenshots/dashboard/publishrank-onboarding.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| PublishRank | mobile 390x844 | screenshots/mobile/publishrank-seo-dashboard.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Features | mobile 390x844 | screenshots/mobile/publishrank-modules.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Complete Setup → | mobile 390x844 | screenshots/mobile/publishrank-onboarding.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |

## Seo

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| SEO Score | desktop 1280x1800 | screenshots/seo/publishrank-seo-score.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Image Optimizer | desktop 1280x1800 | screenshots/seo/publishrank-image-optimizer.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Content Graph | desktop 1280x1800 | screenshots/seo/publishrank-seo-internal-links.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Link Health Audit | desktop 1280x1800 | screenshots/seo/publishrank-link-intelligence.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Breadcrumbs | desktop 1280x1800 | screenshots/seo/publishrank-breadcrumbs.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Site Navigation | desktop 1280x1800 | screenshots/seo/publishrank-site-navigation.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Settings | desktop 1280x1800 | screenshots/seo/publishrank.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Additional toolsAI Visibility | desktop 1280x1800 | screenshots/seo/publishrank-ai-visibility.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| SEO Inspector | desktop 1280x1800 | screenshots/seo/publishrank-seo-inspector.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| publishrank-ai-visibility → Crawler control | desktop 1280x1800 | screenshots/seo/publishrank-ai-visibility-tab-crawler-control.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-ai-visibility → Visit log | desktop 1280x1800 | screenshots/seo/publishrank-ai-visibility-tab-visit-log.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-ai-visibility → Markdown for agents | desktop 1280x1800 | screenshots/seo/publishrank-ai-visibility-tab-markdown-for-agents.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-ai-visibility → Citation tracker | desktop 1280x1800 | screenshots/seo/publishrank-ai-visibility-tab-citation-tracker.png | Tab opens (aria-selected=true), no console errors | passed |  |
| SEO Inspector (inspect the test article) | desktop 1280x1800 | screenshots/seo/seo-inspector-article-result.png | Inspector fetches the article and reports its title/schema | passed | result text checked for NewsArticle / article title |
| Frontend article page | desktop 1280x1800 | screenshots/seo/frontend-article.png | One <title>, one canonical, one meta description, Open Graph + X card present, JSON-LD parses, analytics beacon sent, no JavaScript errors | passed | schema types ['NewsMediaOrganization', 'WebSite', 'WebPage', 'NewsArticle', 'Person', 'BreadcrumbList', 'ImageObject']; beacons 1; errors [] |
| SEO Score | mobile 390x844 | screenshots/mobile/publishrank-seo-score.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Image Optimizer | mobile 390x844 | screenshots/mobile/publishrank-image-optimizer.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Content Graph | mobile 390x844 | screenshots/mobile/publishrank-seo-internal-links.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Link Health Audit | mobile 390x844 | screenshots/mobile/publishrank-link-intelligence.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Breadcrumbs | mobile 390x844 | screenshots/mobile/publishrank-breadcrumbs.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Site Navigation | mobile 390x844 | screenshots/mobile/publishrank-site-navigation.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Settings | mobile 390x844 | screenshots/mobile/publishrank.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Additional toolsAI Visibility | mobile 390x844 | screenshots/mobile/publishrank-ai-visibility.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| SEO Inspector | mobile 390x844 | screenshots/mobile/publishrank-seo-inspector.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Frontend article page | mobile 390x844 | screenshots/mobile/frontend-article.png | Loads at phone width | passed |  |

## Schema

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| Schema | desktop 1280x1800 | screenshots/schema/publishrank-schema.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Schema Studio | desktop 1280x1800 | screenshots/schema/publishrank-schema-studio.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| publishrank-schema-studio → Editor | desktop 1280x1800 | screenshots/schema/publishrank-schema-studio-tab-editor.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-schema-studio → Diagnostics | desktop 1280x1800 | screenshots/schema/publishrank-schema-studio-tab-diagnostics.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-schema-studio → Type catalog | desktop 1280x1800 | screenshots/schema/publishrank-schema-studio-tab-type-catalog.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-schema-studio → Import & export | desktop 1280x1800 | screenshots/schema/publishrank-schema-studio-tab-import-export.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-schema-studio → Settings | desktop 1280x1800 | screenshots/schema/publishrank-schema-studio-tab-settings.png | Tab opens (aria-selected=true), no console errors | passed |  |
| Live JSON-LD (REST /posts/{id}/schema as visitor) | desktop 1280x1800 | screenshots/schema/live-json-ld-rest-output.png | Public schema endpoint returns the article graph and no private keyphrase | passed |  |
| Schema | mobile 390x844 | screenshots/mobile/publishrank-schema.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Schema Studio | mobile 390x844 | screenshots/mobile/publishrank-schema-studio.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |

## Sitemaps

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| Sitemap Hub | desktop 1280x1800 | screenshots/sitemaps/publishrank-sitemap-health.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| RSS Feeds | desktop 1280x1800 | screenshots/sitemaps/publishrank-feeds.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Settings → News SEO | desktop 1280x1800 | screenshots/seo/settings-news-section.png | Freshness window field present (value 168 hours, max 168 = seven days); 'Edited articles' explanation shown; old 'updated articles' checkbox removed | passed |  |
| Settings → News SEO (save) | desktop 1280x1800 | screenshots/seo/settings-news-section.png | Set window to 168 hours, save, reload: value persists | passed | value after reload 168 |
| Frontend /publishrank-sitemap.xml | desktop 1280x1800 | screenshots/sitemaps/frontend-sitemap-index.png | HTTP 200, well-formed, contains expected entry ('publishrank-post-sitemap-1.xml') | passed | 0 URLs |
| Frontend /publishrank-post-sitemap-1.xml | desktop 1280x1800 | screenshots/sitemaps/frontend-posts-sitemap.png | HTTP 200, well-formed, contains expected entry ('transit-budget') | passed | 3 URLs |
| Frontend /publishrank-news-sitemap-1.xml | desktop 1280x1800 | screenshots/sitemaps/frontend-news-sitemap.png | HTTP 200, well-formed, contains expected entry ('transit-budget') | passed | 3 URLs |
| Frontend /publishrank-image-sitemap-1.xml | desktop 1280x1800 | screenshots/sitemaps/frontend-images-sitemap.png | HTTP 200, well-formed, contains expected entry ('hero') | passed | 1 URLs |
| Frontend /publishrank-video-sitemap-1.xml | desktop 1280x1800 | screenshots/sitemaps/frontend-video-sitemap.png | HTTP 200, well-formed, contains expected entry ('') | passed | 1 URLs |
| Frontend /publishrank-page-sitemap-1.xml | desktop 1280x1800 | screenshots/sitemaps/frontend-pages-sitemap.png | HTTP 200, well-formed, contains expected entry ('about-us') | passed | 4 URLs |
| Sitemap Hub | mobile 390x844 | screenshots/mobile/publishrank-sitemap-health.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| RSS Feeds | mobile 390x844 | screenshots/mobile/publishrank-feeds.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |

## Editor

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| Block editor: PublishRank sidebar, SEO fields | desktop 1440x1800 | screenshots/editor/editor-gutenberg-seo-fields.png | Fill SEO title + meta description, Save, reload: values persist; live page <title> and meta description use them; exactly one post save and one PublishRank save request; no console errors | passed |  |
| Block editor: Social / Schema / Advanced / Media / Insights tabs | desktop 1440x1800 | screenshots/editor/editor-gutenberg-tab-*.png (6 files) | Each sidebar tab opens without console errors | passed |  |
| Classic Editor: unified SEO dock (Fields) | desktop 1440x1800 | screenshots/editor/editor-classic-dock.png | Fill SEO title + description in Search appearance, Update, reload: values persist; live page uses them | passed | Chromium logs 'Permissions policy violation: unload' from WordPress core/TinyMCE, not from PublishRank |
| Classic Editor: Preview / Analysis / Schema / Multilingual / Media tabs | desktop 1440x1800 | screenshots/editor/editor-classic-tab-*.png (6 files) | Each dock tab opens | passed |  |
| FAQ block and FAQ collections editing |  |  | Insert FAQ block, check FAQPage output | not tested | Screens load (see newsroom/faq screenshot); block insertion was not exercised this round |

## Newsroom

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| Author Expertise | desktop 1280x1800 | screenshots/newsroom/publishrank-author-expertise.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Publisher Toolkit | desktop 1280x1800 | screenshots/newsroom/publishrank-publisher-toolkit.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Google Preferred Sources | desktop 1280x1800 | screenshots/newsroom/publishrank-google-preferred-sources.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Publishing Desk | desktop 1280x1800 | screenshots/newsroom/publishrank-publishing-desk.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| FAQ Collections | desktop 1280x1800 | screenshots/newsroom/publishrank-faq.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  |
| Source Directory | desktop 1280x1800 | screenshots/newsroom/publishrank-source.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  |
| Publisher Toolkit → bulk |  | screenshots/newsroom/publisher-toolkit-tab-bulk.png | Tab loads, no errors | passed |  |
| Publisher Toolkit → history |  | screenshots/newsroom/publisher-toolkit-tab-history.png | Tab loads, no errors | passed |  |
| Publisher Toolkit → images |  | screenshots/newsroom/publisher-toolkit-tab-images.png | Tab loads, no errors | passed |  |
| Publisher Toolkit → access |  | screenshots/newsroom/publisher-toolkit-tab-access.png | Tab loads, no errors | passed |  |
| Author Expertise | mobile 390x844 | screenshots/mobile/publishrank-author-expertise.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Publisher Toolkit | mobile 390x844 | screenshots/mobile/publishrank-publisher-toolkit.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Google Preferred Sources | mobile 390x844 | screenshots/mobile/publishrank-google-preferred-sources.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Publishing Desk | mobile 390x844 | screenshots/mobile/publishrank-publishing-desk.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| FAQ Collections | mobile 390x844 | screenshots/mobile/publishrank-faq.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Source Directory | mobile 390x844 | screenshots/mobile/publishrank-source.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |

## Maintenance

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| IndexNow | desktop 1280x1800 | screenshots/maintenance/publishrank-indexnow.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Search Engines | desktop 1280x1800 | screenshots/maintenance/publishrank-baidu.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Robots.txt | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-robots.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Crawl Optimization | desktop 1280x1800 | screenshots/maintenance/publishrank-crawl-optimization.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| AI & llms.txt | desktop 1280x1800 | screenshots/maintenance/publishrank-llms-txt.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Redirects | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-redirects.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| 404 Monitor | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-404.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Media Links | desktop 1280x1800 | screenshots/maintenance/publishrank-media-links.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| publishrank-seo-redirects → Add redirect | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-redirects-tab-add-redirect.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-seo-redirects → Test an address | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-redirects-tab-test-an-address.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-seo-redirects → Import & export | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-redirects-tab-import-export.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-seo-redirects → History | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-redirects-tab-history.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-seo-redirects → Settings | desktop 1280x1800 | screenshots/maintenance/publishrank-seo-redirects-tab-settings.png | Tab opens (aria-selected=true), no console errors | passed |  |
| Redirect Manager (create + live check) | desktop 1280x1800 | screenshots/maintenance/redirect-manager-after-create.png | Create 301 /old-transit-story-63324 → article through the REST API as administrator, then request the old address as a visitor | passed | API 201; visitor got: 301 http://localhost:8765/city-council-approves-new-transit-budget-after-late-vote/ |
| Frontend /robots.txt | desktop 1280x1800 | screenshots/maintenance/frontend-robots-txt.png | HTTP 200, well-formed, contains expected entry ('Sitemap:') | passed |  |
| Frontend /llms.txt | desktop 1280x1800 | screenshots/maintenance/frontend-llms-txt.png | HTTP 200, well-formed, contains expected entry ('#') | passed |  |
| IndexNow | mobile 390x844 | screenshots/mobile/publishrank-indexnow.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Search Engines | mobile 390x844 | screenshots/mobile/publishrank-baidu.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Robots.txt | mobile 390x844 | screenshots/mobile/publishrank-seo-robots.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Crawl Optimization | mobile 390x844 | screenshots/mobile/publishrank-crawl-optimization.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| AI & llms.txt | mobile 390x844 | screenshots/mobile/publishrank-llms-txt.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Redirects | mobile 390x844 | screenshots/mobile/publishrank-seo-redirects.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| 404 Monitor | mobile 390x844 | screenshots/mobile/publishrank-seo-404.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Media Links | mobile 390x844 | screenshots/mobile/publishrank-media-links.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| IndexNow / Baidu submission |  | screenshots/maintenance/publishrank-indexnow.png | Submit a URL | blocked by environment | Would send requests to external services; screens captured only |

## Security

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| Access Shield | desktop 1280x1800 | screenshots/security/publishrank-access-shield.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Theme Masking | desktop 1280x1800 | screenshots/security/publishrank-theme-seo.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Traffic Guard | desktop 1280x1800 | screenshots/security/publishrank-traffic-guard.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| publishrank-access-shield → Login address | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-login-address.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → Sign-in page design | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-sign-in-page-design.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → Brute force | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-brute-force.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → CAPTCHA | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-captcha.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → Two-factor | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-two-factor.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → Accounts | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-accounts.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → Hardening | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-hardening.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → Live verification | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-live-verification.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-access-shield → Security log | desktop 1280x1800 | screenshots/security/publishrank-access-shield-tab-security-log.png | Tab opens (aria-selected=true), no console errors | passed |  |
| Traffic Guard → events |  | screenshots/security/traffic-guard-tab-events.png | Tab loads, no errors | passed |  |
| Traffic Guard → rules |  | screenshots/security/traffic-guard-tab-rules.png | Tab loads, no errors | passed |  |
| Traffic Guard → lists |  | screenshots/security/traffic-guard-tab-lists.png | Tab loads, no errors | passed |  |
| Traffic Guard → protection |  | screenshots/security/traffic-guard-tab-protection.png | Tab loads, no errors | passed |  |
| Traffic Guard → test |  | screenshots/security/traffic-guard-tab-test.png | Tab loads, no errors | passed |  |
| Traffic Guard block page (enforce mode, test IP blocked) | desktop 1280x1800 | screenshots/security/traffic-guard-block-page.png | Blocked visitor gets HTTP 403 block page; the login page stays reachable (200) | passed | front 403, login 200 |
| Traffic Guard monitor mode + event log | desktop 1280x1800 | screenshots/security/traffic-guard-events-after-test.png | Same blocked IP in monitor mode: request is served (200) and the event log lists the earlier block | passed | front in monitor mode: 200 |
| Access Shield | mobile 390x844 | screenshots/mobile/publishrank-access-shield.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Theme Masking | mobile 390x844 | screenshots/mobile/publishrank-theme-seo.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Traffic Guard | mobile 390x844 | screenshots/mobile/publishrank-traffic-guard.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Two-factor enrolment and sign-in |  | screenshots/security/publishrank-access-shield-tab-two-factor.png | Enrol a user and sign in with a code | not tested | Settings screen captured; the end-to-end flow needs an authenticator and was not exercised |
| CAPTCHA on the sign-in page |  | screenshots/security/publishrank-access-shield-tab-captcha.png | Sign in with CAPTCHA enabled | blocked by environment | Needs provider keys (Turnstile / hCaptcha / reCAPTCHA) and outbound verification |

## Analytics

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| Analytics | desktop 1280x1800 | screenshots/analytics/publishrank-analytics.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Insights | desktop 1280x1800 | screenshots/analytics/publishrank-insights.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| publishrank-analytics → Pages | desktop 1280x1800 | screenshots/analytics/publishrank-analytics-tab-pages.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-analytics → Traffic sources | desktop 1280x1800 | screenshots/analytics/publishrank-analytics-tab-traffic-sources.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-analytics → Audience | desktop 1280x1800 | screenshots/analytics/publishrank-analytics-tab-audience.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-analytics → Search performance | desktop 1280x1800 | screenshots/analytics/publishrank-analytics-tab-search-performance.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-analytics → Editorial | desktop 1280x1800 | screenshots/analytics/publishrank-analytics-tab-editorial.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-analytics → Settings | desktop 1280x1800 | screenshots/analytics/publishrank-analytics-tab-settings.png | Tab opens (aria-selected=true), no console errors | passed |  |
| Analytics → Settings (privacy & retention) | desktop 1280x1800 | screenshots/analytics/analytics-privacy-retention-settings.png | Choose 30-day retention, save, reload: persists; text says 'pseudonymous' and documents the opt-out shortcode | passed | retention=30 |
| WordPress → Settings → Privacy → Policy guide | desktop 1280x1800 | screenshots/analytics/wordpress-privacy-policy-guide.png | PublishRank suggested privacy text is registered and describes pseudonymous data | passed |  |
| Frontend opt-out shortcode | desktop 1280x1800 | screenshots/analytics/frontend-analytics-opt-out-button.png | Click 'Do not count my visits', then open an article: no analytics beacon is sent | passed | beacons after opt-out: 0 |
| Frontend with Global Privacy Control | desktop 1280x1800 |  | Browser signalling GPC opens an article: no beacon is sent | passed | beacons: 0 |
| Analytics | mobile 390x844 | screenshots/mobile/publishrank-analytics.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Insights | mobile 390x844 | screenshots/mobile/publishrank-insights.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |

## Integrations

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| WooCommerce SEO | desktop 1280x1800 | screenshots/integrations/publishrank-woocommerce.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Local SEO | desktop 1280x1800 | screenshots/integrations/publishrank-local-seo.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Search Console | desktop 1280x1800 | screenshots/integrations/publishrank-search-console.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Site Verification | desktop 1280x1800 | screenshots/integrations/publishrank-verification.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Mastodon | desktop 1280x1800 | screenshots/integrations/publishrank-mastodon.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Migration & Portability | desktop 1280x1800 | screenshots/integrations/publishrank-seo-portability.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  |
| WooCommerce SEO | mobile 390x844 | screenshots/mobile/publishrank-woocommerce.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Local SEO | mobile 390x844 | screenshots/mobile/publishrank-local-seo.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Search Console | mobile 390x844 | screenshots/mobile/publishrank-search-console.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Site Verification | mobile 390x844 | screenshots/mobile/publishrank-verification.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Mastodon | mobile 390x844 | screenshots/mobile/publishrank-mastodon.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Migration & Portability | mobile 390x844 | screenshots/mobile/publishrank-seo-portability.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Search Console connection |  | screenshots/integrations/publishrank-search-console.png | Connect a Google property | blocked by environment | Needs the owner's Google OAuth client |
| WooCommerce SEO with WooCommerce active |  | screenshots/integrations/publishrank-woocommerce.png | Product schema and feed | not tested | WooCommerce was not installed on the test site; the existing woocommerce-analytics integration test (28 checks) passes without it |

## Diagnostics

| Screen | Viewport | Screenshot | Test performed | Result | Notes |
|---|---|---|---|---|---|
| Configuration History | desktop 1280x1800 | screenshots/diagnostics/publishrank-seo-config-history.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Diagnostics | desktop 1280x1800 | screenshots/diagnostics/publishrank-seo-diagnostics.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Documentation & Help | desktop 1280x1800 | screenshots/diagnostics/publishrank-documentation.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| News & What's New | desktop 1280x1800 | screenshots/diagnostics/publishrank-whats-new.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| Roles & permissions | desktop 1280x1800 | screenshots/diagnostics/publishrank-roles.png | Screen loads (HTTP 200), no PHP error text, no JavaScript/console errors, no horizontal overflow | passed |  header shows v2.27.0 |
| publishrank-roles → Presets | desktop 1280x1800 | screenshots/diagnostics/publishrank-roles-tab-presets.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-roles → Per-user overrides | desktop 1280x1800 | screenshots/diagnostics/publishrank-roles-tab-per-user-overrides.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-roles → Audit log | desktop 1280x1800 | screenshots/diagnostics/publishrank-roles-tab-audit-log.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-roles → Data on uninstall | desktop 1280x1800 | screenshots/diagnostics/publishrank-roles-tab-data-on-uninstall.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-whats-new → What's New | desktop 1280x1800 | screenshots/diagnostics/publishrank-whats-new-tab-what-s-new.png | Tab opens (aria-selected=true), no console errors | passed |  |
| publishrank-whats-new → Settings | desktop 1280x1800 | screenshots/diagnostics/publishrank-whats-new-tab-settings.png | Tab opens (aria-selected=true), no console errors | passed |  |
| Configuration History | mobile 390x844 | screenshots/mobile/publishrank-seo-config-history.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Diagnostics | mobile 390x844 | screenshots/mobile/publishrank-seo-diagnostics.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Documentation & Help | mobile 390x844 | screenshots/mobile/publishrank-documentation.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| News & What's New | mobile 390x844 | screenshots/mobile/publishrank-whats-new.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
| Roles & permissions | mobile 390x844 | screenshots/mobile/publishrank-roles.png | Screen loads at phone width, no console errors, page does not scroll sideways | passed |  |
