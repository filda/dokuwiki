#!/bin/bash
# Builds dokuwiki-<name>.tgz and .zip from HEAD plus vendor/, which is not in git,
# and checks what they contain.
# Run after "composer install --no-dev". Usage: .github/release-archives.sh [<name>]
# Without a name (outside a release) it builds dokuwiki-test-<short commit>.
set -o errexit -o nounset -o pipefail
name=${1:-test-$(git rev-parse --short=7 HEAD)}
[[ -e vendor/autoload.php ]] || { echo "vendor/ is missing, run composer install --no-dev first" >&2; exit 1; }

# files of the libraries that DokuWiki does not need at runtime
trim=(
    'vendor/bin/**'
    'vendor/*/*/phpunit.xml*'
    'vendor/*/*/.travis.yml'
    'vendor/*/*/.github/**'
    'vendor/*/*/bin/**'
    'vendor/*/*/tests/**'
    'vendor/*/*/test/**'
    'vendor/*/*/doc/**'
    'vendor/*/*/docs/**'
    'vendor/*/*/contrib/**'
    'vendor/splitbrain/php-archive/apigen.neon'
    'vendor/splitbrain/php-archive/generate-api.sh'
    'vendor/paragonie/random_compat/build-phar.sh'
    'vendor/paragonie/random_compat/dist/**'
    'vendor/paragonie/random_compat/other/**'
    'vendor/simplepie/simplepie/db.sql'
    'vendor/splitbrain/php-cli/examples/**'
    'vendor/splitbrain/php-cli/screenshot*'
    'vendor/splitbrain/php-cli/generate-api.sh'
    'vendor/splitbrain/php-cli/apigen.neon'
)

# a tree of HEAD plus vendor/ and the plugin compatibility list, built in a temporary
# index, so that git archive applies export-ignore and the file modes the same way as
# for tracked files
index=$(mktemp)
trap 'rm -f "$index"' EXIT
export GIT_INDEX_FILE=$index
git read-tree HEAD
git add --force -- vendor "${trim[@]/#/:(glob,exclude)}"
git update-index --add --cacheinfo "100644,$(git hash-object -w tests/extensions/extensions.json),data/extensions.json"
tree=$(git write-tree)
unset GIT_INDEX_FILE

echo "====== PlayGround ======" > playground.txt
# the tree is archived rather than the commit, because for a commit git
# prepends a pax global header that php-archive unpacks as a stray file
# tar.umask keeps the group-writable bit out of the archived modes
for format in tgz zip; do
    git -c tar.umask=0022 archive --format=$format -9 \
        --prefix="dokuwiki-$name/data/pages/playground/" \
        --add-file=playground.txt \
        --prefix="dokuwiki-$name/" \
        --output="dokuwiki-$name.$format" \
        "$tree"
done
rm playground.txt

# what a release must and must not contain
for archive in "dokuwiki-$name.tgz" "dokuwiki-$name.zip"; do
    if [[ $archive == *.zip ]]; then
        files=$(unzip -Z1 "$archive")
    else
        files=$(tar --list --gzip --file "$archive")
    fi
    for path in doku.php vendor/autoload.php vendor/.htaccess data/extensions.json data/pages/playground/playground.txt; do
        grep --quiet --line-regexp --fixed-strings "dokuwiki-$name/$path" <<< "$files" ||
            { echo "$archive lacks $path" >&2; exit 1; }
    done
    for path in tests/ docker/ vendor/bin/ composer.json phpcs.baseline.xml DEVELOPMENT.md docker-compose.yml; do
        if grep --quiet "^dokuwiki-$name/$path" <<< "$files"; then
            echo "$archive contains $path" >&2
            exit 1
        fi
    done
done
