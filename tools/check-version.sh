#!/usr/bin/env bash
# Validate active release metadata when the plugin header is the version source of truth.
# Usage: tools/check-version.sh (run from anywhere)
set -u
root="$(cd "$(dirname "$0")/.." && pwd)"
header=$(grep -m1 -E '^ \* Version:' "$root/publishrank.php" | sed -E 's/.*Version:[[:space:]]*//' | tr -d '\r ')
if [ -z "$header" ]; then
  echo "FAIL  plugin header version missing"
  exit 1
fi
status=0
check() { # label value
  if [ "$2" = "$header" ]; then
    printf 'ok    %-34s %s\n' "$1" "$2"
  else
    printf 'FAIL  %-34s %s (expected %s)\n' "$1" "${2:-missing}" "$header"
    status=1
  fi
}
check "readme.txt Stable tag" "$(grep -m1 '^Stable tag:' "$root/readme.txt" | sed -E 's/Stable tag:[[:space:]]*//' | tr -d '\r ')"
check "readme.txt top changelog" "$(grep -m1 -E '^= [0-9]' "$root/readme.txt" | sed -E 's/= ([^ ]+) =.*/\1/')"
check "changelog.txt top entry" "$(grep -m1 -E '^= [0-9]' "$root/changelog.txt" | sed -E 's/= ([^ ]+) =.*/\1/')"
if grep -Fq "get_file_data( __FILE__, array( 'Version' => 'Version' ), 'plugin' )" "$root/publishrank.php" \
  && grep -Fq "define( 'PUBLISHRANK_SEO_VERSION', ! empty( \$publishrank_header['Version'] ) ? \$publishrank_header['Version'] : '0.0.0' );" "$root/publishrank.php"; then
  echo "ok    plugin version constant derives from header"
else
  echo "FAIL  plugin version constant does not derive from header"
  status=1
fi
if grep -Fq "return defined( 'PUBLISHRANK_SEO_VERSION' ) ? PUBLISHRANK_SEO_VERSION : '0.0.0';" "$root/src/Core/Branding.php"; then
  echo "ok    branding uses plugin version constant"
else
  echo "FAIL  branding version lookup"
  status=1
fi
exit "$status"
