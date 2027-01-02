#!/bin/bash
# Switches a clean installation of the latest upstream release to the given archive with the Channel
# Upgrade plugin and back to upstream, checking after each step that the wiki answers, the list of
# installed files verifies and nothing was logged as an error.
# Usage: .github/upgrade-cycle.sh dokuwiki-<name>.tgz
# CHANNELUPGRADE=<dir> takes the plugin from a local checkout instead of its main branch.
# GITHUB_TOKEN, if set, is passed to the plugin for the GitHub API.
set -o errexit -o nounset -o pipefail
archive=$1
container=dokuwiki-upgrade-cycle
port=8098
url=http://127.0.0.1:$port
root=/var/www/html

docker rm --force "$container" > /dev/null 2>&1 || true
trap 'docker rm --force "$container" > /dev/null' EXIT
docker run --detach --name "$container" --publish "$port:80" php:8.3-apache > /dev/null
docker cp "$archive" "$container:/tmp/new.tgz"
if [[ -n ${CHANNELUPGRADE:-} ]]; then
    tar --create --directory "$CHANNELUPGRADE" --exclude=.git --exclude=.idea . |
        docker exec --interactive "$container" sh -c 'mkdir /tmp/plugin && tar --extract --directory /tmp/plugin'
else
    curl --silent --show-error --fail --location --proto =https --proto-redir =https \
        https://github.com/filda/dokuwiki-plugin-channelupgrade/archive/refs/heads/main.tar.gz |
        docker exec --interactive "$container" sh -c 'mkdir /tmp/plugin && tar --extract --gzip --strip-components=1 --directory /tmp/plugin'
fi
auth=()
[[ -n ${GITHUB_TOKEN:-} ]] && auth=(--header "Authorization: Bearer $GITHUB_TOKEN")
latest=$(curl --silent --show-error --fail "${auth[@]}" https://api.github.com/repos/dokuwiki/dokuwiki/releases/latest)
upstream=$(grep --max-count=1 --only-matching 'https://[^"]*/dokuwiki-[^"]*\.tgz' <<< "$latest")
curl --silent --show-error --fail --location --proto =https --proto-redir =https "$upstream" | docker exec --interactive "$container" sh -c "
    tar --extract --gzip --strip-components=1 --directory $root
    chown --recursive www-data:www-data $root
    sed --in-place 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
    apache2ctl graceful 2> /dev/null"
curl --silent --retry 10 --retry-connrefused --output /dev/null "$url/doku.php"
result=$(curl --silent --fail "$url/install.php" \
    --data-urlencode 'l=en' --data-urlencode 'd[title]=Upgrade cycle' --data-urlencode 'd[acl]=on' \
    --data-urlencode 'd[superuser]=admin' --data-urlencode 'd[fullname]=Admin' \
    --data-urlencode 'd[email]=admin@example.com' --data-urlencode 'd[password]=upgrade-cycle' \
    --data-urlencode 'd[confirm]=upgrade-cycle' --data-urlencode 'd[policy]=0' \
    --data-urlencode 'd[license]=cc-by-sa' --data-urlencode 'submit=Save')
grep --quiet 'finished successfully' <<< "$result" || { echo 'install.php did not finish' >&2; exit 1; }
docker exec "$container" sh -c "cp -r /tmp/plugin $root/lib/plugins/channelupgrade && chown -R www-data $root/lib/plugins"

upgrade() {
    docker exec --user www-data --workdir "$root" --env "GITHUB_TOKEN=${GITHUB_TOKEN:-}" "$container" \
        php bin/plugin.php channelupgrade --loglevel notice "$@" run
    # opcache checks the files for changes only every 2 seconds, until then Apache runs the old code
    sleep 3
}
check() {
    local code
    code=$(curl --silent --output /dev/null --write-out '%{http_code}' "$url/doku.php")
    [[ $code == 200 ]] || { echo "doku.php answered $code" >&2; exit 1; }
    docker exec --workdir "$root" "$container" sha256sum --check --quiet data/dist-files.sha256
    if docker exec "$container" sh -c "cat $root/data/log/error/* 2> /dev/null" | grep .; then
        echo 'errors were logged' >&2
        exit 1
    fi
    echo "$1: $(docker exec "$container" cat "$root/VERSION")"
}

echo "upstream: $(docker exec "$container" cat "$root/VERSION")"
upgrade --archive /tmp/new.tgz
check 'switched to'
upgrade --channel upstream --ignoreversions
check 'back to'
if docker exec "$container" test -e "$root/inc/DistFiles.php"; then
    echo 'inc/DistFiles.php, a file only DokuWiki NG has, was not deleted' >&2
    exit 1
fi
echo "upgrade cycle with $archive passed"
