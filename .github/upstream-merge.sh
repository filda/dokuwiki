#!/bin/bash
# Starts the merge of new upstream commits on a new branch from main, does the mechanical part of it
# and writes a draft of the PR text with what is left. Commits and pushes nothing.
# Usage: .github/upstream-merge.sh [COMMIT], default: upstream's master. See docs/upstream-merge.md

# the backticks are Markdown
# shellcheck disable=SC2016
set -o errexit -o nounset -o pipefail
cd "$(dirname "$0")/.."

fail() {
    echo "$1" >&2
    exit 1
}

# a section of the PR text with the input, nothing without input
section() {
    local lines
    lines=$(cat)
    [[ -z "$lines" ]] || printf '## %s\n\n%s\n\n' "$1" "$lines"
}

[[ -z "$(git status --porcelain)" ]] || fail 'The working directory is not clean.'
git fetch --quiet origin main upstream
if [[ $# -gt 0 ]]; then
    new=$(git rev-parse --verify "$1^{commit}")
else
    git fetch --quiet --no-tags https://github.com/dokuwiki/dokuwiki.git master
    new=$(git rev-parse FETCH_HEAD)
fi
base=$(git rev-parse origin/upstream)
# otherwise git would offer all the processed commits again, as conflicts
git merge-base --is-ancestor "$base" origin/main \
    || fail 'main does not contain the branch upstream, see "When the link is missing" in docs/upstream-merge.md.'
git merge-base --is-ancestor "$new" origin/main && fail 'Nothing new to merge.'

git switch --quiet --no-track --create "upstream-merge-${new:0:9}" origin/main
# directoryRenames puts new files where we moved the rest of their directory
git -c rerere.enabled=true -c merge.directoryRenames=true merge --no-ff --no-commit \
    --message "Merge upstream ${new:0:9}" "$new" || true
git rev-parse --quiet --verify MERGE_HEAD > /dev/null || fail 'The merge did not start.'

# wait: a failed command in <(...) would otherwise look like an empty list
mapfile -d '' -t unwanted < <(.github/unwanted-files.sh --null)
wait "$!"
removed=''
for file in "${unwanted[@]}"; do
    if [[ $file != _test/* ]]; then
        git --literal-pathspecs rm --quiet --force -- "$file"
        removed+="- \`$file\`"$'\n'
        continue
    fi
    target=tests/${file#_test/}
    # a conflict or a different file in the new place needs a decision
    if [[ -n "$(git --literal-pathspecs ls-files --unmerged -- "$file")" ]]; then
        continue
    elif [[ ! -e $target ]]; then
        mkdir --parents "$(dirname "$target")"
        git mv -- "$file" "$target"
    elif cmp --silent "$file" "$target"; then
        git --literal-pathspecs rm --quiet --force -- "$file"
    fi
done

attributes=$(mktemp)
trap 'rm --force "$attributes"' EXIT
echo '*.php diff=php' > "$attributes"
# the functions that upstream changed in a file, from the hunk headers
functions() {
    git --literal-pathspecs -c core.attributesFile="$attributes" diff --unified=0 "$base" "$new" -- "$1" \
        | sed --quiet --regexp-extended 's/^@@ .* @@.*function +&?([A-Za-z0-9_]+).*/`\1()`/p' \
        | sort --unique | paste --serial --delimiters=, | sed 's/,/, /g'
}

mapfile -d '' -t files < <(git diff -z --name-only --diff-filter=U | sort --zero-terminated --unique)
wait "$!"
conflicts=''
for file in "${files[@]}"; do
    note=$(functions "$file")
    [[ -n "$(git --literal-pathspecs ls-files --stage -- "$file" | awk '$3 == 2')" ]] \
        || note="we deleted it${note:+; $note}"
    conflicts+="- [ ] \`$file\`${note:+ ($note)}: "$'\n'
done

mapfile -d '' -t unwanted < <(.github/unwanted-files.sh --null)
wait "$!"
misplaced=''
for file in "${unwanted[@]}"; do
    misplaced+="- [ ] \`$file\`"$'\n'
done

mapfile -d '' -t files < <(git diff -z --cached --name-only --diff-filter=A HEAD)
wait "$!"
added=''
for file in "${files[@]}"; do
    [[ $file == _test/* ]] || added+="- \`$file\`"$'\n'
done

draft=$(git rev-parse --git-path upstream-merge.md)
{
    .github/upstream-commits.sh "$base" "$new" | grep --invert-match '^When every commit'
    section 'Conflicts and how they were solved' <<< "${conflicts%$'\n'}"
    section 'Still in an unwanted place' <<< "${misplaced%$'\n'}"
    section 'New files' <<< "${added%$'\n'}"
    section 'Removed, DWA does not have this part' <<< "${removed%$'\n'}"
} > "$draft"
cat "$draft"
echo "Draft of the PR text: $draft"
