# PublishRank 2.27.0 — performance measurements

Environment: WordPress 7.1.5, PHP 8.4.28 built-in server (4 workers, no opcode-cache tuning), SQLite, Twenty Twenty-Five, no page cache, no object cache, one machine. Posts were inserted directly into the database (short bodies, one category), so these numbers describe this machine only. They are useful for comparing rows with each other, not for predicting a production server.

Each cell: server time in ms / database queries / peak memory in MB / time to first byte in ms, three consecutive requests (the first can be cold). Sitemap rows show time to first byte only.

## Summary

| Measurement | Result |
|---|---|
| Plugin overhead on a single article (plugin off vs on, 4 posts) | +3 to 4 queries, +3.6 MB, about +12 ms |
| 2.26.2 vs 2.27.0 at 10,000 posts | No measurable difference (this release did not target speed) |
| Article page, 4 → 100,003 posts | 63 ms → 125 ms, 41 queries throughout |
| Post sitemap file, cold build | 1,000 URLs 110 ms; 10,000 URLs 915 ms; 50,000 URLs about 4.6 s |
| Post sitemap file, cached | 19–80 ms |
| Sitemap index, cached | 18–45 ms |
| News sitemap | 17–44 ms |
| Sitemap files at 100,003 posts | 3 files (50,000 + 50,000 + 3), all listed in the index after the 2.27.0 fix |

Observations:

* The cold build of a full 50,000-URL file takes several seconds on this machine. It is cached for an hour and refreshed per file, but on slow shared hosting the first request after a change could approach a timeout. Pre-building in the background after invalidation would remove that risk.
* Category archives slow down with table size (93 ms at 10,000 posts, 387 ms at 100,003). The query count does not change, so this is the database (SQLite here), not PublishRank.

Not measured: admin screen timings, analytics write volume under load, MySQL / MariaDB, object-cache behaviour, real article bodies and images.

## Raw output

```
### PublishRank 2.27-dev ACTIVE, ~60 posts (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 68 30 11.3 69 | 54 30 11.3 55 | 57 30 11.3 59
single post    | 63 40 11.4 64 | 63 40 11.4 64 | 62 40 11.4 63
category       | 52 32 11.3 53 | 58 32 11.3 60 | 54 32 11.3 55
sitemap index  |    35 |    18 |    18
post sitemap 1 |    25 |    21 |    19
news sitemap   |    24 |    18 |    18
robots.txt     | 18 13 6.1 18 | 18 13 6.1 19 | 17 13 6.1 18
llms.txt       | 43 35 9.2 43 | 19 15 6.1 19 | 20 15 6.1 20
### PublishRank INACTIVE (WordPress only), 4 posts (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 47 27 7.6 48 | 43 27 7.6 43 | 47 27 7.6 47
single post    | 52 37 7.8 53 | 52 37 7.8 52 | 50 37 7.8 50
category       | 42 28 7.7 42 | 42 28 7.7 42 | 41 28 7.7 42
seeded to 1000 in 0.9s
### ACTIVE, 1,000 posts (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 60 30 11.3 61 | 58 30 11.3 59 | 57 30 11.3 58
single post    | 67 41 11.4 68 | 62 41 11.4 64 | 63 41 11.4 64
category       | 65 32 11.3 67 | 63 32 11.3 64 | 65 32 11.3 66
sitemap index  |    40 |    18 |    19
post sitemap 1 |    110 |    19 |    18
news sitemap   |    18 |    18 |    17
robots.txt     | 17 13 6.1 17 | 17 13 6.1 17 | 17 13 6.1 17
llms.txt       | 18 15 6.1 19 | 18 15 6.1 18 | 18 15 6.1 19
seeded to 10000 in 9s
### ACTIVE (2.27 build), 10,000 posts (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 79 30 11.3 80 | 66 30 11.3 67 | 63 30 11.3 64
single post    | 76 41 11.4 77 | 77 41 11.4 78 | 75 41 11.4 76
category       | 96 32 11.3 97 | 94 32 11.3 95 | 93 32 11.3 94
sitemap index  |    82 |    21 |    21
post sitemap 1 |    915 |    31 |    28
news sitemap   |    21 |    21 |    20
robots.txt     | 22 13 6.1 23 | 21 13 6.1 22 | 21 13 6.1 21
llms.txt       | 28 15 6.1 28 | 26 15 6.1 27 | 26 15 6.1 26
### BEFORE: original 2.26.2, 10,000 posts (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 66 30 11.3 67 | 61 30 11.3 62 | 59 30 11.3 60
single post    | 70 41 11.4 71 | 68 41 11.4 69 | 67 41 11.4 69
category       | 88 32 11.3 89 | 88 32 11.3 89 | 89 32 11.3 90
sitemap index  |    61 |    20 |    20
post sitemap 1 |    915 |    30 |    27
news sitemap   |    22 |    20 |    20
robots.txt     | 20 13 6.1 20 | 19 13 6.1 20 | 20 13 6.1 20
llms.txt       | 26 15 6.1 27 | 26 15 6.1 26 | 25 15 6.1 26
### AFTER: 2.27 build, 10,000 posts (repeat) (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 68 30 11.3 69 | 63 30 11.3 64 | 59 30 11.3 60
single post    | 68 41 11.4 69 | 67 41 11.4 69 | 67 41 11.4 68
category       | 88 32 11.3 89 | 88 32 11.3 89 | 93 32 11.3 94
sitemap index  |    61 |    20 |    20
post sitemap 1 |    914 |    29 |    28
news sitemap   |    20 |    20 |    20
robots.txt     | 20 13 6.1 20 | 22 13 6.1 22 | 20 13 6.1 20
llms.txt       | 28 15 6.1 28 | 28 15 6.1 28 | 28 15 6.1 29
seeded to 100000 in 92.6s
### 2.27 build, 100,000 posts (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 92 38 11.3 93 | 84 30 11.3 85 | 80 30 11.3 81
single post    | 125 41 11.4 127 | 125 41 11.4 126 | 124 41 11.4 125
category       | 393 32 11.3 394 | 387 32 11.3 389 | 387 32 11.3 388
sitemap index  |    438 |    46 |    45
post sitemap 1 |    4594 |    81 |    78
news sitemap   |    44 |    43 |    44
robots.txt     | 42 13 6.1 42 | 42 13 6.1 42 | 41 13 6.1 41
llms.txt       | 99 15 6.1 99 | 97 15 6.1 97 | 96 15 6.1 96
### 2.27 build, 100,000 posts, after background preparation (each cell: server-ms queries peakMB ttfb-ms; 3 runs, first may be cold)
home           | 89 30 11.3 90 | 85 30 11.3 86 | 84 30 11.3 85
single post    | 125 41 11.4 126 | 124 41 11.4 125 | 132 41 11.4 133
category       | 383 32 11.3 384 | 381 32 11.3 383 | 381 32 11.3 382
sitemap index  |    42 |    42 |    44
post sitemap 1 |    77 |    76 |    73
news sitemap   |    91 |    42 |    42
```
