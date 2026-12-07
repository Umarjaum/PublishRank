# PublishRank 2.27.0 — package, backup and rollback

## Packages

| File | What it is |
|---|---|
| `PublishRank-v2.27.0.zip` | Installable plugin, 385 files, built with `tools/build_plugin_zip.py` (no tests, tools or developer docs). Its file-path set matches the supplied archive exactly. SHA-256 `831fe3e452822e88ad2d1a9e92e85899ca4c3dba6fc9e974168c5a25dba66ecb` |
| `PublishRank-2.26.2.zip` | Previous installable package retained at `publishrank-site/public/downloads/PublishRank-2.26.2.zip` for rollback. No full source ZIP was supplied or created for 2.27.0. |

## What was and was not backed up

No backup of the production site exists from this session, because the production site was never accessed. **Before installing 2.27.0 on the live site, take a full database and files backup with the host's tool or a backup plugin and confirm it restores.** Install on staging first if one exists.

2.27.0 makes no database schema change (schema version stays 8) and does not delete or rewrite any option, post meta or table row during the upgrade.

## Verified on the test installation

A second, empty WordPress 7.1.5 was created for this, according to the supplied rollback report. These install/upgrade/rollback steps were not independently rerun during publication preparation because the new 2.27.0 test harness was absent from the supplied source.

| Step | Result |
|---|---|
| Install `PublishRank-v2.27.0.zip` on a clean site and activate | Supplied report says activated; front page, article, sitemap index, News sitemap, robots.txt, llms.txt and REST all HTTP 200; no PHP errors logged |
| Deactivate | Front page and article HTTP 200; PublishRank sitemap address redirects to WordPress's own |
| Reactivate, set News window to 168 h, save an SEO title | Stored |
| Roll back using the previous 2.26.2 ZIP | Supplied report says version 2.26.2 active; window still 168; SEO title still shown on the article; front page, sitemap and login HTTP 200 |
| Upgrade again to 2.27.0 | Version 2.27.0; same settings and title; HTTP 200 |

## How to roll back on a real site

1. Download the previous 2.26.2 ZIP from the official PublishRank website or WordPress.org, then use Plugins → Add New → Upload Plugin → choose `PublishRank-2.26.2.zip` → "Replace current with uploaded". Settings and content are kept.
2. With WP-CLI, use the downloaded file: `wp plugin install /path/to/PublishRank-2.26.2.zip --force`.
3. If the admin is unreachable, replace the `wp-content/plugins/publishrank` folder over SFTP with the 2.26.2 folder.

After a rollback, 2.26.2 behaviour returns: edited older articles re-enter the News sitemap if the "updated articles" option was on, keyphrases are printed in public keywords again, and PublishRank meta is visible in the core REST API again.

One-way effect: visitor codes older than one day that 2.27.0 purged are not restored (they would have been purged a day later anyway). Daily totals are not affected.

## Publication status

* GitHub: `Umarjaum/PublishRank` main contains the 2.27.0 release commit; annotated tag `v2.27.0` and the public release are live at https://github.com/Umarjaum/PublishRank/releases/tag/v2.27.0. The attached ZIP SHA-256 is `831fe3e452822e88ad2d1a9e92e85899ca4c3dba6fc9e974168c5a25dba66ecb`.
* WordPress.org SVN: trunk release committed as r3850397; tag `2.27.0` created as r3850400. The tag export was verified against the installable ZIP: all 385 paths and file contents match, and the trunk working copy is clean. The public API reports version 2.27.0; the official download returned HTTP 200 and its archive has the same 385 paths and file hashes as the built ZIP.
* Official websites: the PublishRank site and UmarJaum site commits are pushed to their `main` branches. Live release pages, reports, screenshots, download ZIP and PublishRank JSON feed returned HTTP 200; the feed reports `latest_version` 2.27.0.
* Regenerate `languages/publishrank.pot` (`wp i18n make-pot . languages/publishrank.pot`) and update the Urdu translation for the new strings.
