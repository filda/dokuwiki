#!/bin/bash
# Lists the commits in upstream's master that are not in our branch upstream yet, as Markdown for
# an issue. Prints nothing when there are none. The branch marks how far we have processed upstream.
# Usage: .github/upstream-commits.sh [BASE] [NEW], default: origin/upstream and upstream's master
set -o errexit -o nounset -o pipefail
url=https://github.com/dokuwiki/dokuwiki
base=${1:-origin/upstream}
if [ $# -gt 1 ]; then
    new=$(git rev-parse --verify "$2^{commit}")
else
    git fetch --quiet --no-tags "$url.git" master
    new=$(git rev-parse FETCH_HEAD)
fi

# Only a hint, so rather too much: upstream has no fixed prefix, not even a fixed spelling ("seurity").
# The second line finds fixes that do not say they are about security; the words were chosen on upstream's
# history. Left out as too common: permission, token, login, password, cookie, clean.
security='sec?urity|vulnerab|CVE-|GHSA-|XSS|CSRF|injection'
security+='|attack|exploit|malicious|disclos|credential|secret|\btrust(ed|ing|s)?\b'
security+='|\bACL (check|rule)s?\b|arbitrary (html|code|file)|\bescape\b.*\b(user|data)'

security_commits='' other_commits='' translations=0
for commit in $(git rev-list --reverse --no-merges "$base..$new"); do
    subject=$(git log -1 --format=%s "$commit" | tr -d '`')
    # code, so that #123 and @name in the subject do not link to anything here
    line="- [${commit:0:9}]($url/commit/$commit) $(git log -1 --format=%cs "$commit") \`$subject\`"$'\n'
    if grep --quiet --extended-regexp --ignore-case "$security" <<< "$(git log -1 --format=%B "$commit")"; then
        security_commits+=$line
    elif [[ $subject == 'Translation update'* ]]; then
        translations=$((translations + 1))
    else
        other_commits+=$line
    fi
done

[ -n "$security_commits$other_commits" ] || [ "$translations" -gt 0 ] || exit 0

[ -z "$security_commits" ] || printf '## Maybe security\n\n%s\n' "$security_commits"
[ -z "$other_commits" ] || printf '## Other\n\n%s\n' "$other_commits"
[ "$translations" -eq 0 ] || printf 'Translation updates: %s\n\n' "$translations"
printf '[All changes](%s/compare/%s...%s)\n\n' "$url" "$(git rev-parse "$base")" "$new"
# shellcheck disable=SC2016
printf 'When every commit is merged, see `docs/upstream-merge.md`, move the branch `upstream` to %s. The next run then closes this issue.\n' "\`${new:0:9}\`"
