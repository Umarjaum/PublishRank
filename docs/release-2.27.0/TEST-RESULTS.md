# PublishRank 2.27.0 — test results

The supplied report records tests on a disposable WordPress 7.1.5 / PHP 8.4.28 / SQLite site. None ran on the owner's site. The new 2.27.0 test runner and test files named below were not included in the supplied package or support archive and are absent from the synchronized GitHub source tree. The totals below are therefore supplied-report results, not checks independently rerun from this source checkout.

## Supplied automated integration test results

The supplied report says the integration suite was run with `wp eval-file tests/run.php` (or `PR_WP_PATH=/path/to/wordpress php tests/run.php`). These tests create and delete real posts, users and rows and should only be run on disposable sites. The named new runner and test scripts are not present in this release checkout.

| Test file | Checks | Passed | Failed | New in 2.27.0 |
|---|---|---|---|---|
| `news-sitemap-integration.php` | 41 | 41 | 0 | yes |
| `analytics-privacy-integration.php` | 29 | 29 | 0 | yes |
| `rest-permissions-integration.php` | 30 | 30 | 0 | yes |
| `traffic-guard-integration.php` | 38 | 38 | 0 | yes |
| `sitemap-integration.php` | 12 | 12 | 0 | yes |
| `seo-score-integration.php` | 10 | 10 | 0 | yes |
| `identity-country-integration.php` | 44 | 44 | 0 | |
| `roles-integration.php` | 15 | 15 | 0 | |
| `upgrade-integration.php` | 17 | 17 | 0 | |
| `v225-integration.php` | 15 | 15 | 0 | |
| `whats-new-integration.php` | 42 | 42 | 0 | fixture corrected |
| `woocommerce-analytics-integration.php` | 28 | 28 | 0 | |
| **Total** | **321** | **321** | **0** | |

The News sitemap test was also run against the unmodified 2.26.2 provider: 5 of its 41 checks fail there, which confirms it detects the original defect.

## Browser tests (Playwright, headless Chromium)

See `SCREENSHOT-INDEX.md` for every row.

| Result | Count |
|---|---|
| Passed | 161 |
| Failed | 0 |
| Partially passed | 0 |
| Not tested | 3 |
| Blocked by environment | 3 |

## Module checklist

P = passed, N = not tested, B = blocked by environment, — = not applicable.

| Module | Fresh install | Activation | Save and reload | Frontend output | Permissions | Deactivation | Upgrade keeps data |
|---|---|---|---|---|---|---|---|
| Core / settings | P | P | P (News settings) | P | P | P | P |
| Titles, meta, canonical | P | P | P (both editors) | P | P | — | P |
| News sitemap | P | P | P | P | — | — | P |
| XML sitemaps | P | P | N | P | — | — | P |
| Schema (automatic graph) | P | P | N | P | P (REST) | — | N |
| Schema Studio | P | P | N | N | P (REST) | — | N |
| Analytics | P | P | P | P | P | — | P |
| Redirects | P | P | P (created through REST) | P (live 301) | P | — | N |
| 404 monitor | P | P | N | N | P | — | N |
| Traffic Guard | P | P | P (through its API) | P (live 403 / 200) | P | — | P |
| Access Shield | P | P | N | N | P (REST) | — | P (existing test) |
| Newsroom / Publishing Desk / Source Directory | P | P | N | — | P (REST) | — | N |
| Block editor sidebar | — | — | P | P | P (meta auth) | — | — |
| Classic Editor dock | — | — | P | P | N | — | — |
| WooCommerce SEO | P (screen) | P | N | N | P (REST) | — | N |
| Local SEO | P (screen) | P | N | N | N | — | N |
| Search Console | P (screen) | P | B | — | N | — | N |
| IndexNow / Baidu | P (screen) | P | B | — | N | — | N |
| Migration & Portability | P (screen) | P | N | — | N | — | N |
| llms.txt / robots.txt | P | P | N | P | — | — | N |

"Fresh install" and "Deactivation" refer to the packaged ZIP installed into a second clean WordPress (see ROLLBACK.md).

## Not executed

* PHPUnit: the repository's `phpunit.xml.dist` points at `tests/bootstrap.php` and `tests/cases/`, neither of which exists. The integration files above are the working suite.
* PHP_CodeSniffer with the WordPress standard: not installed in the environment.
* Automated accessibility scan (axe), Lighthouse, Google Rich Results Test, Schema.org validator.
* MySQL / MariaDB, PHP 7.4, WordPress 6.3, multisite.


## Release-preparation checks rerun from the synchronized source

These checks were run during publication preparation and are separate from the supplied integration/browser totals above:

| Check | Result |
|---|---|
| PHP syntax (`php -l`) | Passed for all 279 PHP files in the synchronized source checkout, using PHP 8.3.6 CLI. This is a syntax check, not a WordPress runtime test. |
| `tools/check-version.sh` | Passed after updating the checker to validate the version derived from the plugin header. |
| Installable ZIP integrity | Passed; the rebuilt 385-file ZIP has the same relative file-path set as the supplied archive. |
| Integration and browser suite | Not rerun: the new 2.27.0 runner and test scripts described in the supplied report were absent from the supplied archives and the synchronized GitHub tree. |

The rebuilt ZIP SHA-256 is `831fe3e452822e88ad2d1a9e92e85899ca4c3dba6fc9e974168c5a25dba66ecb`. The full release scope and compatibility limits remain in `AUDIT-REPORT.md` and `ROLLBACK.md`.
