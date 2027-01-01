#!/bin/bash
# Fails and lists the files in git that match unwanted-files.txt.
# Usage: .github/unwanted-files.sh [--null], with --null only the list, ended by NUL, for other scripts
set -o errexit -o nounset -o pipefail
cd "$(dirname "$0")/.."

mapfile -t paths < <(grep --invert-match --extended-regexp '^(#|$)' .github/unwanted-files.txt)
# without a path git would list everything
[[ ${#paths[@]} -gt 0 ]] || exit 0

if [[ ${1:-} == --null ]]; then
    git ls-files -z --deduplicate -- "${paths[@]}"
    exit 0
fi

files=$(git ls-files --deduplicate -- "${paths[@]}")
[[ -n "$files" ]] || exit 0

printf '%s\n' "$files"
echo '::error::These files must not be in the repository, see .github/unwanted-files.txt'
exit 1
