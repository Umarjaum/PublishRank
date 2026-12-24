# PublishRank 3.1.0 — implementation report

Baseline: 3.0.0. This release implements milestones 1–3 and 12 of the 3.1 plan, the Article Intelligence part of
milestone 2, and parts of milestones 5, 7 and 10. The other milestones are **not implemented** and are listed
at the end. Nothing in this report is claimed without a test that was run; see `TEST-RESULTS.md`.

## Implemented

| Plan item | Status | Where |
|---|---|---|
| Invisible text on screens | Fixed (dashboard tool-card buttons were white on white) | `assets/css/theme-2027.css` |
| 1. Search Query Intelligence | Implemented: topic clustering, intent, branded/non-branded, query-to-page mapping, queries by page, impressions without clicks, unexpected queries (in Click Rescue), cannibalisation with "Review"/"Normal" verdicts, movement against the previous equal period, country and device visibility, Discover and News separated when Google returns them, opportunity prioritisation, filters, date comparison, pagination, CSV export | `src/Intelligence/QueryIntel.php`, `Search.php`, `Views.php` |
| 2. Click Rescue Studio | Implemented: weak snippets, real queries, intent mismatch, title/description vs content, alternatives from the local engine with reasons, desktop and mobile previews, original preserved, apply, revision history, rollback (refuses to overwrite a newer edit unless confirmed), before/after tracking | `Snippets.php` |
| 3. Content Decay Monitor | Implemented: clicks, impressions, position, CTR, query coverage, multi-period decline, stale articles with date findings, per-page history, affected queries, possible reasons, recovery steps, configurable thresholds, equal periods, minimum-data floor | `QueryIntel::decay()`, `Search::decay_report()` |
| 4. Article Intelligence 2.0 | Implemented in both editors: coverage (thin/empty sections, question headings with short answers, heading hierarchy, planned sub-topics not covered, off-topic sections), repetition, entities (extraction, unexplained abbreviations, name variants, title/body consistency), quality (unnamed sources, absolute claims, unattributed figures, outdated years, stale relative dates, vague headings, word overuse, intro quality, alt text and captions), planning (brief, supporting headings, checklist saved per post, related articles with link state). Each finding carries its evidence. Not done: changes inside `EditorialAudit.php` and `KeyphraseAnalyzer.php`; the existing score is unchanged | `ContentInsights.php`, `Module.php`, `assets/js/article-intel-2.js` |
| 5. Topic Cluster Manager | Implemented: create, rename, edit, delete, suggestions, pillar detection, supporting articles, missing connections, overlapping subjects, SVG link map, pages without supporting content, gaps from search data | `Clusters.php` |
| 6. Site Audit crawler | Implemented as a new engine (the existing `FrontendScanner`, `ScheduledAudit`, `SeoInspectorPage`, `SitemapHealthPage` are unchanged): response codes, redirect destinations, chains, loops, canonicals, robots directives, indexability, duplicate/missing titles and descriptions, heading hierarchy, broken internal links, missing alt, invalid JSON-LD, known-published-URL inclusion, orphans, paginated archive indexability; progress, limits, depth, exclusions, schedule, re-check, run history, CSV. Confirmed / recommendation / could-not-be-checked are separated | `Crawler.php` |
| 7. Issue Resolution Centre | Implemented: name, URL, severity, evidence, explanation, correction, automatic fix, review status, history; de-duplication by fingerprint; filters | `Issues.php` |
| 10. Media SEO (part) | Missing alt, oversized originals, camera-default file names in the Issue Centre; alt suggestion only from an existing caption/title; approval never overwrites existing alt text | `Diagnostics.php` |
| 13. Internal links (part) | Orphan pages (site audit), cluster link gaps, link map. Existing internal-link modules unchanged | `Crawler.php`, `Clusters.php` |
| 17. Redirects (part) | Rule chains and loops reported in the Issue Centre; one-click "point at the final address" uses the existing redirect engine, so it appears in Redirects → History and can be rolled back there. Chain flattening, history and rollback already existed in 3.0 | `Diagnostics.php` |
| 20. Action Centre | Implemented: prioritised queue, search opportunities, content, technical, media, links, completed, weekly progress; every card opens a workflow | `Page.php`, `Views.php` |
| 21. Discoverability (part) | First-run steps, empty states, searchable settings, permission messages, confirmations, undo where possible, live regions, phone layout — on the new screens only | `Views.php`, `assets/css/intelligence.css` |

## Not implemented in 3.1.0

8 Schema Studio 2.0 · 9 Search Appearance Preview Suite · 11 Image Optimization 2.0 · 12 AI Visibility
Intelligence 2.0 · 14 Newsroom Intelligence 2.0 · 15 WooCommerce SEO 2.0 · 16 Local SEO 2.0 · 18 Sitemap
Intelligence 2.0 · 19 Analytics Intelligence 2.0, and the remaining parts of 10, 13, 17 and 21. The existing
3.0 features in these areas are untouched and keep working.

## Changed and new files

New: `src/Intelligence/` (Text, ContentInsights, QueryIntel, Store, Search, Snippets, Issues, Crawler, Clusters,
Diagnostics, Module, Page, Views), `assets/js/article-intel-2.js`, `assets/js/intelligence.js`,
`assets/css/article-intel-2.css`, `assets/css/intelligence.css`, `docs/release-3.1.0/`.

Changed: `publishrank.php` (version, cron clean-up), `src/Core/Plugin.php` (module registered),
`src/Core/Database.php` (version 9, four tables), `src/Admin/AdminShell.php`, `AdminAssets.php`,
`DashboardPage.php` (navigation entry and card), `src/SEO/ArticleIntelligence.php` (prints the new panel after
the existing report), `assets/css/theme-2027.css` (invisible text fix), `uninstall.php`, `readme.txt`,
`changelog.txt`, `languages/publishrank.pot`, `UPGRADE-STATUS.md`.

## Known limitations

* Search features need a connected Search Console property. They were tested with Google's API mocked; no live
  Google account was used.
* The crawler was tested against a mocked site. In the sandbox a real audit ran end to end, but the sandbox
  redirects anonymous requests to its auto-login, so real HTML parsing over HTTP is not verified on a live site.
* Name detection relies on capital letters and is switched off for scripts without them (for example Urdu and
  Arabic). All other checks run on any script. Claim and date phrases are English only.
* Intent, clustering and "unexpected query" use word stems for English; other languages match on whole words.
* Opportunity ranking uses a generic click-rate curve only to order rows; it is not shown as a forecast.
* The site audit reads up to 512 KB per page and does not run JavaScript.
* New strings are in `publishrank.pot` but not in the Urdu translation, so they show in English.
* The file-integrity baseline is rebuilt when the version changes; nothing to do after updating.
