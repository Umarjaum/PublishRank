# Database migration report — 3.1.0

* Database version 8 → 9 (`publishrank_db_version`), applied by `Core\Database::maybe_install()` on the first
  request after the update, through `dbDelta()`.
* Additive only. Four new tables: `{prefix}publishrank_intel_gsc` (Search Console rows per period),
  `intel_issues` (issue store, unique fingerprint), `intel_revisions` (snippet changes with the replaced value
  and baseline), `intel_crawl` (site audit rows). No existing table, column, option or post meta is altered.
* New options: `publishrank_intel_settings`, `publishrank_intel_clusters`, `publishrank_intel_crawl_runs`,
  `publishrank_intel_gsc_status`, `publishrank_intel_audit` (last 200 sensitive changes). New post meta:
  `_publishrank_intel_checklist`.
* Rollback: reinstalling 3.0.0 leaves the four tables and the options unused; nothing in 3.0 reads them.
  Deleting the plugin with "delete data" drops the tables (they are registered in `Database::keys()`) and
  removes the options, cron events and the post meta.
* Retention: Search Console rows older than 500 days are purged in batches; the 12 latest audit runs are kept.
* Cron: `publishrank_intel_gsc_sync` (weekly, only while Search Console is connected),
  `publishrank_intel_crawl_scheduled` (only when a schedule is chosen), `publishrank_intel_crawl_tick`
  (single events while an audit runs). All are cleared on deactivation and uninstall.

Tested (`tests/integration/01-migration.php`, 27 checks): upgrade from version 8 with the tables absent,
existing redirect rows and options untouched, idempotent re-install, readers fail open and writers refuse
cleanly when a table is missing, settings sanitisation, exactly one scheduled event. Run on SQLite
(WordPress Playground); MySQL and MariaDB were not tested.
