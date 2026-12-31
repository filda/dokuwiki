#!/bin/sh
# Installs the pinned external plugins and templates of each set (primary, popular;
# all sets without arguments) from extensions.json into $EXTENSIONS_DIR/<set>/{plugins,tpl}/<name>.
# A directory already at its pinned commit is kept; anything not in the list is removed.
# Extensions without a usable git repository are pinned by "archive" (URL of a zip) and "sha256".
set -o errexit -o nounset

# Downloads fail now and then with 504, one more attempt is enough
retry() {
    "$@" && return
    echo "failed, next attempt in 30 s: $*" >&2
    sleep 30
    "$@"
}

HERE=$(dirname "$0")
[ $# -gt 0 ] || set -- primary popular
for set in "$@"; do
    DEST=${EXTENSIONS_DIR:-/extensions}/$set
    mkdir --parents "$DEST/plugins" "$DEST/tpl"
    keep=$(mktemp)

    # shellcheck disable=SC2016 # PHP, not shell
    php -r '
        $list = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
        foreach ($list as $e) {
            if ($e["set"] === $argv[1]) {
                $source = isset($e["archive"]) ? "archive $e[archive] $e[sha256]" : "git $e[repo] $e[commit]";
                echo "$e[type] $e[name] $source $e[status]\n";
            }
        }' "$set" "$HERE/extensions.json" |
    while read -r type name method url pin status; do
        case $type in
            plugin) dir=$DEST/plugins/$name ;;
            template) dir=$DEST/tpl/$name ;;
            *) echo "unknown type '$type' for $name" >&2; exit 1 ;;
        esac
        [ "$status" = skip ] && continue
        echo "$dir" >> "$keep"
        if [ "$(cat "$dir/.pinned" 2>/dev/null)" = "$pin" ]; then
            continue
        fi
        echo "$type $name: $pin"
        rm --recursive --force "$dir"
        if [ "$method" = archive ]; then
            tmp=$(mktemp --directory)
            retry curl --fail --silent --show-error --location --output "$tmp/archive.zip" "$url"
            if ! echo "$pin  $tmp/archive.zip" | sha256sum --check --status; then
                echo "$name: $url has changed, check the new version and update sha256 in extensions.json" >&2
                exit 1
            fi
            unzip -q "$tmp/archive.zip" "$name/*" -d "$tmp"
            mv "$tmp/$name" "$dir"
            rm --recursive --force "$tmp"
        else
            git init --quiet "$dir"
            retry git -C "$dir" fetch --quiet --depth 1 "$url" "$pin"
            git -C "$dir" -c advice.detachedHead=false checkout --quiet FETCH_HEAD
            rm --recursive --force "$dir/.git"
        fi
        echo "$pin" > "$dir/.pinned"
    done

    for dir in "$DEST"/plugins/* "$DEST"/tpl/*; do
        [ -e "$dir" ] || continue
        if ! grep --quiet --line-regexp --fixed-strings "$dir" "$keep"; then
            echo "removing $dir"
            rm --recursive --force "$dir"
        fi
    done
    rm --force "$keep"
done
