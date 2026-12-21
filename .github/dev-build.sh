#!/bin/bash
# Builds a dev release of HEAD: writes VERSION (dev<date> <commit>), updates data/deleted.files,
# commits both locally (never pushed) and builds dokuwiki-<name>.tgz/.zip from that commit.
# Run after "composer install --no-dev". Prints name= and version= for GITHUB_OUTPUT.
set -o errexit -o nounset -o pipefail
commit=$(git rev-parse --short=7 HEAD)
version="dev$(date --utc +%F) $commit"
name=${version/ /-}

echo "$version" > VERSION
"$(dirname "$0")/deleted-files.sh"
git add VERSION data/deleted.files
git -c user.name=dev-build -c user.email=dev-build@localhost commit --quiet --message "$version"
"$(dirname "$0")/release-archives.sh" "$name" >&2

echo "name=$name"
echo "version=$version"
