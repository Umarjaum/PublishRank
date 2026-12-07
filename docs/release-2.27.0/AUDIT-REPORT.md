# PublishRank 2.27.0 — audit, repair and verification report

## 1. Executive summary

PublishRank 2.26.2 (identical to GitHub `main`, commit `570b8f1`) was audited and repaired; the supplied updated plugin package is prepared for publication as 2.27.0.

The two issues the owner already knew about were real and are fixed:

* **News sitemap.** With the default settings, editing any older article put it back into the News sitemap for 48 hours. Eligibility now depends only on the original publication date. The freshness window setting (1–168 hours, so seven days) is untouched.
* **Analytics privacy.** The readme said "PublishRank does not include visitor analytics" while a first-party tracker is on by default. The documentation now matches the code, Do Not Track / Global Privacy Control are honoured on the server as well, and visitors have an opt-out button.

Nine further defects were found independently and fixed (section 4). The supplied test report records 321 passing integration checks and 161 passing browser checks on the disposable test site. The new 2.27.0 test scripts named in that report were not included in the supplied archives and are absent from the synchronized GitHub checkout, so those results could not be independently rerun from this release source.

**Limits of this round, stated plainly:**

* No WordPress site was connected to the session (the connection request was declined), so **nothing was inspected, changed or tested on the owner's live site**. The supplied report says testing ran on a disposable WordPress 7.1.5 / PHP 8.4 / SQLite install; the test-harness source gap is described above.
* The full redesign of every admin screen, a feature-by-feature build-out against Yoast and Rank Math, and migration tests with real competitor data were **not** done. The admin screens were crawled, found consistent and error-free at desktop and phone width, and only concrete defects were fixed.
* At the time this supplied audit was written, nothing had been published. Publication progress is recorded separately in this release's rollback and publication report.

## 2. Source of truth established

| Question | Answer |
|---|---|
| Repository / branch | `github.com/Umarjaum/PublishRank`, `main`, head `570b8f1 Release PublishRank 2.26.2` (cloned read-only) |
| Uploaded package | `publishrank.2.26.2.zip`, 404 files; every file identical to `main` (the repository additionally holds tests, tools, composer files and developer docs) |
| Version running on the real site | **Unknown — not accessible** |
| Local vs installed files identical | **Unknown — not accessible** |
| WordPress / PHP / database on the real site | **Unknown — not accessible** |
| Active themes, plugins, caches on the real site | **Unknown — not accessible** |
| Test environment | WordPress 7.1.5, PHP 8.4.28, SQLite 3 through the WordPress SQLite integration, Twenty Twenty-Five 1.5, PHP built-in web server, WP-Cron disabled (run manually) |

## 3. Implementation inventory (discovery)

272 PHP files (about 80,000 lines), 48 JavaScript files, 50 stylesheets, 23 custom database tables (schema version 8), 83 REST route registrations, 19 AJAX actions, about 60 `admin-post` actions, 4 WP-CLI command classes, 48 admin screens.

Checks run across the whole code base:

| Check | Result |
|---|---|
| PHP syntax, every file, PHP 8.2 and 8.4 | Clean |
| Every admin screen opens, desktop and 390 px | 48 of 48, no PHP error text, no console errors, no sideways scrolling |
| Every REST route called as visitor, subscriber, contributor (all methods) and as author/editor/admin (GET) | See section 6 |
| Every AJAX and `admin-post` handler has a nonce check and a capability check | Yes. All use `AdminAssets::guard()`, `Suite::guard()` or an explicit `check_admin_referer` + capability; the one `nopriv` action (newsroom calendar feed) compares a secret token with `hash_equals` |
| `unserialize` | Only with `allowed_classes => false` |
| Outbound requests | User-supplied URLs pass `wp_http_validate_url` (loopback, link-local and private ranges refused; verified with `169.254.169.254`, `127.0.0.1`, `[::1]`, `10.0.0.5`, `file://`) |
| CSV exports | Cells starting with `= + - @` are neutralised |
| File upload (newsroom attachments) | Extension allow-list, random file name, stored outside the web root, 0600 |
| Placeholder or static dashboard numbers | None found: dashboard, analytics and sitemap figures come from the database |

Not inspected line by line: the 2,200-line article analysis, Local SEO, the onboarding wizard, Mastodon, the media-link migrator and the internal-link engine were exercised through their screens and existing tests but not fully code-reviewed.

## 4. Defects found and fixed

| # | Area | Defect in 2.26.2 | Fix in 2.27.0 | Regression test |
|---|---|---|---|---|
| 1 | News sitemap | An article published outside the window re-entered the sitemap for 48 h after any edit ("updated articles", on by default) and was sorted as if new | Eligibility by original publication date only; ordering by publication date; option retired (stored value kept) | `news-sitemap-integration.php` (41 checks; 5 of them fail on 2.26.2) |
| 2 | Privacy docs | Readme denied having visitor analytics; UI said "no IP addresses stored" without saying a code is derived from the IP | Readme Privacy section rewritten; settings screen and WordPress privacy-policy guide describe pseudonymous data, retention, opt-out | `analytics-privacy-integration.php`, browser check |
| 3 | Analytics | DNT / GPC honoured only by the page script | Also checked on the server (`DNT: 1`, `Sec-GPC: 1`) | same |
| 4 | Analytics | No visitor opt-out; visitor codes kept two days and only purged by WP-Cron; kept after uninstall | `[publishrank_analytics_optout]` shortcode; codes purged after one day, also on salt rotation; erased on uninstall; 30-day retention choice | same + browser check |
| 5 | REST privacy | Core `/wp/v2/posts` returned `_publishrank_seo_focus_keyword` and other registered meta to anonymous visitors | Protected PublishRank meta returned only to users who can edit the post | `rest-permissions-integration.php` |
| 6 | Public output | Focus keyword and keyphrase lists printed in JSON-LD `keywords` and the keywords meta tag (so also visible through the public `/head` and `/schema` REST routes) | Not printed unless `publishrank_public_keyphrases` returns true | same |
| 7 | Newsroom | Duplicate-headline check returned the exact headline of another author's draft to contributors | Headline and ID withheld unless the user can edit that post; the warning remains | same |
| 8 | Technical SEO | Search-result pages: canonical and schema IDs pointed at the homepage; title was "Archives" | Self canonical, own IDs, "Search results for …" | `frontcheck` evidence (section 8) |
| 9 | Sitemaps | Cached sitemaps kept the old host after `home` / `siteurl` / permalink structure changed; moving an article into an excluded category did not refresh the News sitemap | Both now invalidate | `sitemap-integration.php`, `news-sitemap-integration.php` |
| 10 | Sitemaps at scale | After growing past 50,000 URLs the index kept listing the old number of files until a cron recount (up to 6 h without WP-Cron), although the extra files already answered | Index cache key includes the stored total; overdue recount runs on demand | `sitemap-integration.php`; reproduced with 100,003 posts |
| 11 | SEO score | A 45-word article with three failed checks scored 88 "Good" | Ceiling 69 while too short, 79 with three or more failed checks; reason shown | `seo-score-integration.php` |
| 12 | UI | Dashboard feature names truncated ("Google News …"); "Maximum News URLs" field clipped its value | Names wrap; field widened | Screenshots |
| 13 | Tooling | The supplied audit reports a missing `tests/run.php`, a version-check script that assumed a literal constant, and an outdated fixture | The source version checker was updated to validate the header-derived constant; the reported runner and new regression tests were not supplied and remain unavailable for independent rerun | Updated version checker; test source gap described above |

## 5. Defects and gaps found and **not** fixed

| Area | Finding | Why it is open |
|---|---|---|
| Newsroom module (`src/Newsroom/advanced.php`, `Newsroom.php`) | About 50 interface strings are hard-coded English (`wp_die('Permission denied.')`, headings, buttons), so they cannot be translated (Urdu included) | Mechanical but wide change in dense code; needs its own pass with translation review |
| Translation template | `languages/publishrank.pot` and the Urdu files were not regenerated for the new 2.27.0 strings | `wp i18n` was not available in the test environment |
| Editors | After a block-editor save the analysis and "resolved values" refreshes each run twice | Cosmetic performance cost (two small AJAX calls); cause not traced |
| Sitemap stylesheet | Chromium no longer applies XSLT, so people opening a sitemap in Chrome will see raw XML | Browser platform change; crawlers are unaffected. A plain HTML sitemap viewer would be the replacement |
| Date archives | Indexable by default (`publishrank_noindex_date_archives` off) | Product decision; Yoast disables date archives by default on single-author sites |
| Analytics default | Visitor measurement is on by default | Left as is so no existing feature is silently disabled; now disclosed. Making it opt-in for new installs is the owner's call |
| Core REST index | `/wp-json/publishrank/v1` lists route names to anyone | Standard WordPress behaviour; no data is exposed |
| Test residue | The analytics test leaves its hits in the day's totals | Tests are documented as "disposable WordPress only" |

## 6. REST API test report

Method: `tests/rest-permissions-integration.php` creates one user per role, a draft and a published post carrying a secret keyphrase, then calls every `publishrank/v1` route. Result: 30 of 30 checks pass.

| Group | Visitor | Subscriber | Contributor | Author | Editor | Admin |
|---|---|---|---|---|---|---|
| `GET posts/{id}/seo`, `/head`, `/schema` — published post | 200, no editorial fields | 200, same | 200, same | 200, same | 200, full | 200, full |
| same — draft | 401 | 403 | 403 | 403 (not owner) | 200 | 200 |
| `GET posts/{id}/analysis` | 401 | 403 | 403 | 403 (not owner) | 200 | 200 |
| `PATCH posts/{id}/seo` | 401 | 403 | 403 | 403 (not owner) | 200 | 200; unknown field 400 |
| `sitemaps`, `schema-index`, `schema-aggregator`, `ai/markdown/{published}` | 200 (public by design) | 200 | 200 | 200 | 200 | 200 |
| `ai/markdown/{draft}` | 404 | 404 | 404 | 404 | 404 | 404 |
| `collect` (analytics beacon) | 204, rate limited (429), 2 KB body cap | — | — | — | — | — |
| `sources`, `desk/duplicates` | 401 | 403 | 200 (draft headlines of others withheld) | 200 | 200 | 200 |
| Redirects, 404 log, analytics reports, AI log, Access Shield, Traffic Guard, schema library/studio, media links, capabilities, WooCommerce, live sync | 401 | 403 | 403 | 403 | per PublishRank capability | 200 |
| Core `/wp/v2/posts/{id}` | no `_publishrank_*` meta | none | none | none unless editable | full | full |

Requests with invalid parameters return 400 before the permission check (WordPress core validates arguments first); with valid parameters the same routes return 401/403, which the test asserts.

## 7. News sitemap verification report

Setting used: freshness window 168 hours. 41 of 41 checks pass (`tests/news-sitemap-integration.php`).

| Scenario | Result |
|---|---|
| Seven-day window accepted and stored (168) | Pass |
| New article | Listed |
| 3-day-old article | Listed |
| 3-day-old article edited now | Stays listed; `publication_date` = original; `lastmod` = edit time |
| 10-day-old article | Not listed |
| 10-day-old article edited now | **Not listed** (was listed in 2.26.2) |
| Same with the legacy option stored as on | Not listed |
| Republished (editor sets a new publication date) | Listed |
| Scheduled / future-dated | Not listed |
| Draft, then published | Appears immediately |
| Trashed, deleted | Removed immediately |
| Excluded in the editor, by ID, by category, `noindex`, password protected | Not listed |
| Site time zone UTC+14, UTC−11, UTC+5: 167 h old vs 169 h old | Listed vs not listed in all three |
| Window changed to 48 h and back | Entries follow the setting |
| XML | Well-formed; one `publication_date` per entry; newest publication first |

The sitemap has not been submitted to Google from the test site, and nothing here predicts inclusion in Google News.

## 8. Frontend metadata and schema validation

Rendered HTML of eight page types was fetched as a visitor and parsed.

| Page | `<title>` | Description | Canonical | Robots | JSON-LD types | Graph problems |
|---|---|---|---|---|---|---|
| Home | 1 | none (site tagline empty; the dashboard warns about it) | self | index,follow | NewsMediaOrganization, WebSite, WebPage, ItemList | none |
| Article | 1 | 1 | self | index,follow | + NewsArticle, Person, BreadcrumbList, ImageObject | none |
| Page | 1 | 1 | self | index,follow | + BreadcrumbList | none |
| Category | 1 | 1 | self | index,follow | CollectionPage, ItemList, BreadcrumbList | none |
| Author | 1 | 1 | self | index,follow | ProfilePage, ItemList, Person | none |
| Search | 1 ("Search results for …") | none | self (fixed) | noindex,follow | SearchResultsPage, ItemList | none |
| 404 | 1 | none | none | noindex,follow | WebPage | none |
| Date archive | 1 | 1 | self | index,follow | CollectionPage, ItemList | none |

Checks applied: JSON parses; no duplicate `@id`; every `{"@id": …}` reference resolves inside the graph; the NewsArticle node has headline (≤110 characters), datePublished, dateModified, author, publisher, image and mainEntityOfPage.

**Not done:** Google's Rich Results Test and the Schema.org validator are online tools that need a publicly reachable URL; the test site is local. Schema Studio templates, WooCommerce products, Local Business pages and custom post types were not validated this round. No rich-result eligibility is claimed.

## 9. Security assessment

No critical or high-severity vulnerability was found. Three information-exposure issues (items 5–7 in section 4) were found and fixed.

Traffic Guard (38 checks, `tests/traffic-guard-integration.php`, plus live HTTP):

* Monitor mode with the test client on the block list: front page 200. Enforce mode: front page and article 403 with the block page; `wp-login.php` 200, `/wp-admin/` 302, REST 200, sitemap 200, robots.txt 200.
* Allow list beats block list and temporary blocks; CIDR matching; over-broad networks refused; country block and allow-only modes; unknown-location policy; AND and OR rules; rule test mode never blocks; disabled rules ignored; lowest priority number decides; invalid regular expressions refused; temporary blocks expire; a fake Googlebot from an unrelated address is not treated as verified.
* It is an application-level layer that runs inside WordPress. It is not a WAF and gives no protection against volumetric attacks; the readme already says so.

Access Shield: screens load; the existing 2.25 tests (password policy, signed verification report, upgrade keeps settings) pass. **Not tested end to end:** two-factor enrolment and sign-in, CAPTCHA, the private login address, session limits, emergency recovery. These need a dedicated round with an authenticator and provider keys.

## 10. Accessibility findings

Checked: no horizontal scrolling at 390 px on any of the 48 screens; tabs expose `role="tab"` and `aria-selected`; the SEO score ring has an `aria-label`; notifications carry a visually hidden severity prefix; the new opt-out control is a real `<button>` with `aria-pressed` and a `role="status"` live region.

**Not done:** a full keyboard walk-through, screen-reader testing, automated contrast measurement, and RTL / Urdu rendering. These remain open.

## 11. Compatibility matrix

| Item | Status |
|---|---|
| WordPress 7.1.5 | Tested |
| WordPress 6.3 – 7.0 | Not tested |
| PHP 8.4 | Tested (runtime) |
| PHP 8.2 | Syntax check of every file only |
| PHP 7.4, 8.0, 8.1, 8.3 | Not tested (not available in the environment). Changed code uses only PHP 7.4 syntax |
| SQLite | Tested (the only database available) |
| MySQL, MariaDB | **Not tested this round** |
| Twenty Twenty-Five | Tested |
| Newspaper themes (JNews, Newspaper, …) | Not tested |
| Block editor | Tested |
| Classic Editor 1.6.x | Tested |
| WooCommerce, WPML, Polylang | Not tested |
| Page cache, object cache, Cloudflare, security plugins | Not tested |
| Multisite | Not tested |

## 12. Migration and data safety

Upgrade 2.26.2 → 2.27.0 on the test site: no database schema change (stays at version 8); every option kept, including `publishrank_seo_news_window` (168) and the retired `publishrank_seo_news_include_modified` (kept as stored, no longer read); the integrity baseline refreshes for the new version; `upgrade-integration.php` passes (17 checks).

Behaviour changes an owner should know before updating:

1. Old articles that are in the News sitemap only because they were edited will leave it.
2. `keywords` in structured data and the keywords meta tag lose the focus keyword and keyphrase lists.
3. Anonymous REST consumers that read `meta._publishrank_*` from `/wp/v2/posts` no longer receive it.
4. Visitor codes are kept one day instead of two; a page at exactly midnight may count a returning visitor as new.

Importers (Yoast, Rank Math, All in One SEO, SEOPress, The SEO Framework): the Migration & Portability screen loads; **imports were not run**, because no competitor data set was available. Nothing in this release touches the importers.

## 13. Competitor gap analysis

Sources: Yoast's feature pages (https://yoast.com/yoast-seo-premium-features/, https://yoast.com/features/ai-features/, https://yoast.com/help/yoast-seo-settings-site-features/) and Rank Math's comparison and plugin pages (https://rankmath.com/free-vs-pro/, https://wordpress.org/plugins/seo-by-rank-math/). PublishRank column: confirmed present in the code and screens this round; "present" does not mean every option was tested.

| Capability | Yoast | Rank Math | PublishRank 2.27.0 | Gap / note |
|---|---|---|---|---|
| Titles, descriptions, canonicals, robots, Open Graph, X cards | Free | Free | Present, verified on the frontend | — |
| XML sitemaps | Free | Free | Present; 50,000-URL files verified with 100,003 posts | — |
| News sitemap | Premium (News SEO) | PRO | Present, free; configurable window | Advantage on price; no evidence of Google News outcomes |
| Video sitemap | Premium | PRO | Present | Not tested with real video |
| Redirect manager with CSV | Premium | Free (advanced in PRO) | Present; create + live 301 verified | — |
| 404 monitor | — | Free | Present (opt-in) | Screen only |
| Internal-link suggestions, orphan detection | Premium | PRO / AI | Present (Internal Links, Link Intelligence) | Quality of suggestions not evaluated |
| Multiple keyphrases, synonyms | Premium | Free (5) | Present | — |
| Schema builder / templates | Fixed graph | PRO "Schema Generator" | Schema Studio present | Template conditions not tested this round |
| llms.txt, schema aggregation endpoint, AI bot control | Present | Partly | Present (llms.txt, schema-aggregator, crawler control) | — |
| AI text generation (titles, descriptions, drafts) | Premium | Content AI (paid credits) | **Absent** | Real gap; would need an AI provider and a cost model |
| AI visibility / brand tracking | AI+ | AI Visibility (paid) | Citation tracker present | Needs provider keys; not tested |
| Keyword rank tracker, GA4 integration | — | PRO | **Absent** (Search Console read-only present) | Gap |
| Broken-link detector | — | PRO | Link health in Media Links / Link Intelligence | Not compared |
| Readability analysis | Free | Free | Present | — |
| Google Docs add-on | Premium | — | Absent | Gap, low priority |
| First-party analytics | — | — | Present | Differentiator; privacy now documented |
| Login protection, request firewall | — | — | Present | Differentiator; needs the 2FA / CAPTCHA test round |
| Newsroom workflow, source directory, duplicate headlines | — | — | Present | Differentiator |
| Role-based SEO permissions | Role manager | Role manager | Present; tested per role | — |

No claim is made that PublishRank outperforms either product: no side-by-side measurements were taken.

## 14. Recommended next priorities

1. Run this build on a staging copy of the real site with MySQL or MariaDB and the real theme, then repeat the test suite there.
2. Access Shield round: two-factor, CAPTCHA, private login, recovery, with a lock-out drill.
3. Translate the Newsroom module strings; regenerate the `.pot` and Urdu files; RTL check.
4. Replace the XSLT sitemap view with an HTML viewer.
5. Run the five importers against real Yoast / Rank Math data sets with a preflight and an undo test.
6. Validate Schema Studio templates, Local Business and WooCommerce output with Google's Rich Results Test on a public staging URL.
7. Decide whether analytics should be opt-in on new installs.
8. PHP 7.4 and WordPress 6.3 runs in CI (GitHub Actions matrix), using `tests/run.php`.
