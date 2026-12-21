#!/bin/bash
# Publishes a dev build as a GitHub pre-release, moves the tag dev to its commit and deletes
# old dev releases: the newest 10 and all from the last 30 days stay.
# Usage: .github/dev-publish.sh <name> <version> <commit>. Needs gh with GH_TOKEN.
# With DRY_RUN=1 it only prints which old releases it would delete.
set -o errexit -o nounset -o pipefail
name=$1
version=$2
commit=$3
keep=10
days=30

if [[ -z ${DRY_RUN:-} ]]; then
    gh release create "$name" --target "$commit" --prerelease --title "$version" \
        --notes "Dev build of $commit, see https://github.com/${GITHUB_REPOSITORY}/commit/$commit" \
        "dokuwiki-$name.tgz" "dokuwiki-$name.zip"
    gh api --method PATCH "repos/$GITHUB_REPOSITORY/git/refs/tags/dev" --field sha="$commit" --field force=true \
        > /dev/null 2>&1 ||
        gh api --method POST "repos/$GITHUB_REPOSITORY/git/refs" --field ref=refs/tags/dev --field sha="$commit" > /dev/null
fi

cutoff=$(date --utc --date="-$days days" +%FT%TZ)
gh release list --limit 1000 --json tagName,createdAt \
    --jq '[.[] | select(.tagName | test("^dev[0-9]{4}-[0-9]{2}-[0-9]{2}-"))] | sort_by(.createdAt) | reverse | .[]
          | "\(.createdAt) \(.tagName)"' |
    tail --lines=+$((keep + 1)) |
    while read -r created tag; do
        [[ $created < $cutoff ]] || continue
        if [[ -n ${DRY_RUN:-} ]]; then
            echo "would delete $tag ($created)"
        else
            gh release delete "$tag" --cleanup-tag --yes
        fi
    done
