# PublishRank 2.28.0 — release status

2.28.0 shortens the admin menu (other screens fold into “More tools”) and the block-editor SEO panel, adds the one-save “Minor edit” option that keeps the modified date for typo fixes, and fixes the block-editor panel not being read-only for roles without the Edit SEO permission (the flag arrived from `wp_localize_script` as an empty string). Verified in a sandbox WordPress 7.2 / PHP 8.4 / SQLite with 346 integration checks and a browser run as administrator, author and contributor. Minor edit was also saved once through the Classic Editor in a browser. Not verified: PHP 7.4, MySQL/MariaDB, the owner's live site.

2.27.1 fixes doubled WordPress toolbar icons after a WordPress update (reproduced on WordPress 7.2): “Hide the WordPress version” removed `?ver=` from core asset links, so caches kept the previous release's `admin-bar.css`. Core links now carry an opaque per-release token. Regression test: `tests/asset-version-integration.php`.

2.27.0 is a privacy, News sitemap and reliability release. Editing an older article no longer brings it back into the News sitemap (the configurable freshness window, up to seven days, is unchanged). Analytics privacy documentation matches the code, Do Not Track / Global Privacy Control are honoured on the server, and visitors get an opt-out shortcode. PublishRank post meta and keyphrases are no longer exposed to anonymous visitors. Search-page canonicals, sitemap refresh after a site-address change and the sitemap index on very large sites are fixed. Upgrading keeps every setting and saved value; the retired "updated articles" News option stays stored but has no effect. Evidence: `docs/release-2.27.0/`.

## Previous release: 2.26.2

2.26.2 was the audit-driven release: SEO editing is gated by the Edit SEO permission, the block-editor save bridge no longer replays other plugins' save actions, the Classic Editor gets the full seven-box dock, a Media tab with image details and licence metadata ships in both editors, previews add Bing, LinkedIn and WhatsApp, and a first-class SEO REST API is added. Upgrading keeps every setting and saved value. Evidence: `docs/release-2.26.2/VALIDATION-REPORT.md`.

## Previous release: 2.26.0


2.26.0 adds Schema Studio (templates, dynamic fields, visual editor, graph, diagnostics), multiple Local SEO locations with a live preview, and fixes found by testing across 29 content types, 40 industries, all 134 Local SEO business types and WooCommerce. Upgrading keeps every setting; Schema Studio built-in templates ship switched off, so structured data does not change until you enable a template. Test evidence is in `docs/release-2.26.0/`.

## Previous release: 2.25.1

2.25.1 builds on 2.25.0. It rebuilds Traffic Guard (monitor/enforce modes, protection levels, rule builder with test mode, temporary blocks, rate limiting, bot classification, event log with export and false-positive reporting, rule tester), adds a full ISO 3166-1 country database with a searchable country picker used by Traffic Guard and Access Shield, a native FAQ block with reusable FAQ collections, an SEO Inspector, validated custom JSON-LD, a sign-in page designer for Access Shield, update and What's New notifications with a live indicator, and question-mark help icons throughout.

Upgrading from 2.25.0 keeps every setting. A Traffic Guard that was switched on keeps blocking exactly as before (enforce mode, no new automatic heuristics until you choose a protection level). Two new database tables are created automatically on the first page load after the update.

What was tested, how, and what was not verified is listed in `docs/release-2.25.1/VERIFICATION-REPORT.md`, together with the security, performance, compatibility, licensing and installation reports.
