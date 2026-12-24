# Test results — 3.1.0

Only tests that were actually run are listed.

| Suite | Environment | Result |
|---|---|---|
| Unit: content analysis (`tests/unit/content-insights.php`) | PHP 8.5 and PHP 7.4.33 | 68 passed, 0 failed |
| Unit: query logic (`tests/unit/query-intel.php`) | PHP 8.5 and PHP 7.4.33 | 44 passed, 0 failed |
| Integration: migration | WordPress 7.2, PHP 8.3, SQLite | 27 passed |
| Integration: search sync, Query Intelligence, decay, Click Rescue, API failure | same | 69 passed |
| Integration: issue store, redirect rules, crawler safety and crawl, media | same | 72 passed |
| Integration: clusters, REST, permissions, regression, performance | same | 44 passed |
| Browser: Action Centre workflows (13 checks) | Chromium, administrator | passed |
| Browser: editor panel in block editor, Classic Editor mode and at 390 px (6 checks) | Chromium | passed |
| Screens: all 61 PublishRank admin URLs at 1280 px | Chromium | HTTP 200, no PHP errors, no JavaScript errors, no sideways scrolling, no unreadable text |
| Screens: same at 390 px | Chromium | no unreadable text; two existing screens scroll sideways (Sitemap Hub, Newsroom) — present before this release, not fixed |
| PHP 7.4 syntax | PHP 7.4.33, all 281 PHP files | 0 syntax errors |

The unreadable-text check computes the contrast of every visible text node against its real background,
including hovered buttons and in-page tabs. It found the dashboard buttons (fixed) and, during development,
the selected tab of the new screen (fixed).

Not run: MySQL/MariaDB, PHP 7.4 inside WordPress, a live Search Console account, a live site crawl,
WooCommerce active, multisite, roles other than those named, Safari and Firefox, right-to-left languages,
and the project's older integration suite, which is not part of the package.
