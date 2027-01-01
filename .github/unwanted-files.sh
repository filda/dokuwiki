#!/bin/bash
# Fails and lists the files in git that match unwanted-files.txt.
set -o errexit -o nounset -o pipefail
cd "$(dirname "$0")/.."

mapfile -t paths < <(grep --invert-match --extended-regexp '^(#|$)' .github/unwanted-files.txt)
files=$(git ls-files --deduplicate -- "${paths[@]}")
[[ -n "$files" ]] || exit 0

printf '%s\n' "$files"
echo '::error::These files must not be in the repository, see .github/unwanted-files.txt'
exit 1
