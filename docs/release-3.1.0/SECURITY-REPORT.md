# Security report — 3.1.0

* **Capabilities.** The Action Centre needs `view_reports`. Running checks, audits, clusters and issue review
  need `bulk_edit`; updating search data needs `manage_indexing`; settings need `manage_settings`; changing a
  title or description needs `edit_post` on that post plus `edit_seo`. REST routes use the same rules.
* **Nonces.** Every admin-post handler verifies its own nonce; REST uses the `wp_rest` nonce.
* **Input.** REST arguments have types, enums and length limits (content ≤ 600,000 characters). Admin input is
  unslashed and sanitised; settings are clamped to ranges.
* **Output.** All dynamic output is escaped. The editor panel builds DOM nodes with `textContent`. The cluster
  map is built from numbers and escaped titles.
* **SQL.** All values go through `$wpdb->prepare()`; table names come from `Database::table()`; ORDER BY and
  filter fragments are chosen from fixed lists.
* **SSRF.** The crawler only requests http(s) URLs on the site's own host and port, refuses credentials in
  URLs, uses `wp_safe_remote_get()` with `reject_unsafe_urls`, follows redirects by hand (each hop validated,
  5 at most), sends no cookies, and caps size (512 KB) and time (8 s). Redirects to other hosts are recorded,
  never requested.
* **OAuth.** No change: Search Console tokens stay encrypted by the existing client.
* **Exports.** CSV cells are neutralised against formula injection by the existing `Suite::csv()`.
* **Audit log.** Snippet apply/rollback, cluster changes, alt approval, redirect retargeting, audit start and
  settings changes are recorded (user, time, detail).
* **Never automatic.** No link insertion, no alt overwrite, no redirect creation, no content rewrite.

Tested: permission checks for administrator, author, subscriber and logged-out requests; rejected oversized
and invalid REST input; a filter value containing SQL; private, metadata, look-alike, other-port, credential
and non-http URLs refused; no request left the site during a crawl. No external penetration test was done.
