#!/bin/bash
# Installs the given archive into a clean php:8.3-apache container with .htaccess enabled, runs
# install.php and checks that the wiki answers, data/ is denied, the list of installed files
# verifies and nothing was logged as an error. Usage: .github/install-test.sh dokuwiki-<name>.tgz
set -o errexit -o nounset -o pipefail
archive=$1
container=dokuwiki-install-test
port=8099
url=http://127.0.0.1:$port

docker rm --force "$container" > /dev/null 2>&1 || true
trap 'docker rm --force "$container" > /dev/null' EXIT
docker run --detach --name "$container" --publish "$port:80" php:8.3-apache > /dev/null
docker cp "$archive" "$container:/tmp/dokuwiki.tgz"
docker exec "$container" sh -c '
    tar --extract --gzip --file /tmp/dokuwiki.tgz --strip-components=1 --directory /var/www/html
    chown --recursive www-data:www-data /var/www/html
    sed --in-place "s/AllowOverride None/AllowOverride All/" /etc/apache2/apache2.conf
    apache2ctl graceful 2> /dev/null'
curl --silent --retry 10 --retry-connrefused --output /dev/null "$url/doku.php"

result=$(curl --silent --fail "$url/install.php" \
    --data-urlencode 'l=en' --data-urlencode 'd[title]=Install test' --data-urlencode 'd[acl]=on' \
    --data-urlencode 'd[superuser]=admin' --data-urlencode 'd[fullname]=Admin' \
    --data-urlencode 'd[email]=admin@example.com' --data-urlencode 'd[password]=install-test' \
    --data-urlencode 'd[confirm]=install-test' --data-urlencode 'd[policy]=0' \
    --data-urlencode 'd[license]=cc-by-sa' --data-urlencode 'submit=Save')
grep --quiet 'finished successfully' <<< "$result" || { echo 'install.php did not finish' >&2; exit 1; }

expect() {
    local code
    code=$(curl --silent --output /dev/null --write-out '%{http_code}' "$url/$1")
    [[ $code == "$2" ]] || { echo "$1 answered $code, expected $2" >&2; exit 1; }
}
expect doku.php 200
expect feed.php 200
expect data/dist-files.sha256 403
expect vendor/autoload.php 403

docker exec --workdir /var/www/html "$container" sha256sum --check --quiet data/dist-files.sha256
if docker exec "$container" sh -c 'cat /var/www/html/data/log/error/* 2> /dev/null' | grep .; then
    echo 'errors were logged' >&2
    exit 1
fi
echo "install test of $archive passed"
