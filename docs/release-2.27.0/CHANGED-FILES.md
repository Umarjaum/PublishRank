# PublishRank 2.27.0 — changed files and source reconciliation

Compared with the supplied `PublishRank-v2.27.0.zip` installable package and the cloned GitHub `main` baseline at `570b8f1` (PublishRank 2.26.2).

## Plugin changes in the supplied 2.27.0 package

The installable package updates 22 files:

| File | Change |
|---|---|
| `publishrank.php` | Version 2.27.0 |
| `readme.txt`, `changelog.txt`, `UPGRADE-STATUS.md` | Release notes; privacy wording updated |
| `uninstall.php` | Erase visitor codes and the daily salt; unschedule two analytics events |
| `src/Sitemap/News/NewsSitemapProvider.php` | News sitemap eligibility uses original publication date only |
| `src/Admin/SettingsPage.php` | Retired-field explanation; wider number fields |
| `src/Admin/SitemapHealthPage.php` | Diagnostics wording for the new News sitemap rule |
| `src/Core/Plugin.php` | Refresh sitemaps when site address, permalinks, title, time zone or category assignment changes |
| `src/Sitemap/Engine/SitemapEngine.php` | Include URL totals in sitemap-index cache key |
| `src/Sitemap/Providers/AbstractPostProvider.php` | Recount on demand when a background recount is overdue |
| `src/Analytics/Tracker.php` | Server-side DNT/GPC, opt-out shortcode, privacy text, purge on salt rotation, send-time opt-out check |
| `src/Analytics/Store.php` | Keep visitor codes for one day |
| `src/Admin/AnalyticsPage.php` | Clarify privacy wording and 30-day retention option |
| `src/Meta/PostMeta.php` | Protect post meta in core REST for non-editors; add `keyphrases_are_public()` |
| `src/Meta/MetaGenerator.php` | Search-page canonical/title; exclude keyphrases from public keywords |
| `src/Schema/GraphOutput.php` | Exclude keyphrases from JSON-LD `keywords` by default |
| `src/Newsroom/PublishingDesk.php` | Withhold other authors' draft headlines in duplicate checks |
| `src/SEO/ArticleIntelligence.php` | Add score ceilings and explanatory note |
| `src/Admin/EditorScoreCard.php`, `assets/js/editor-score-card.js` | Display the score-ceiling note |
| `assets/css/dashboard.css` | Allow feature names to wrap |

## Files added to this GitHub source update

The six supplied Markdown reports are added under `docs/release-2.27.0/`. Existing developer tooling and the baseline integration tests remain in the source repository. `tools/check-version.sh` is updated to validate the plugin version derived from its header.

## Test-source discrepancy

The supplied audit and test summaries describe 321 integration checks and 161 browser checks, and name new files including `news-sitemap-integration.php`, `analytics-privacy-integration.php`, `rest-permissions-integration.php`, `traffic-guard-integration.php`, `sitemap-integration.php`, `seo-score-integration.php`, and `tests/run.php`. Those new scripts were not present in the supplied installable ZIP or support archive, and are absent from the cloned GitHub `main` source tree used for this release. The current tree contains only the pre-existing integration tests. Consequently, the test totals below are recorded as supplied report results; the missing 2.27.0 harness cannot be independently rerun from this source update.
