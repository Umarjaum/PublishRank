# Performance report — 3.1.0

Measured in WordPress Playground (PHP 8.3 compiled to WebAssembly, SQLite), which is much slower than a
normal server; treat the figures as upper bounds.

| Operation | Result |
|---|---|
| Deep analysis of a 6,300-word article | 0.07–0.11 s |
| Insert 5,000 Search Console rows | 3.1–4.1 s |
| Paged query list over 5,000 rows | 0.05 s |
| 500 new issues | 2.9–3.5 s |
| Refresh of 500 existing issues | 2.3–2.6 s |

* New scripts and styles load only on the Action Centre and on post editing screens.
* The editor analysis runs on demand (once when the panel is first shown, then on the button).
* Search sync, checks and the site audit are bounded: row limits, 400 media items, 300 posts for clusters,
  2,000 addresses per audit, 6 addresses per batch, each under a transient lock.
* No new autoloaded options. No external service is used for local analysis.
* Not measured: large production databases, MySQL/MariaDB, sites with tens of thousands of posts.
