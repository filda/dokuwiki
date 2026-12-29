# Upgrade and recovery

## Release channels

| Channel | Where                                                                               |
|---------|-------------------------------------------------------------------------------------|
| dev     | pre-releases on https://github.com/filda/dokuwiki/releases, newest first, tag `dev` |
| stable  | upstream: https://github.com/dokuwiki/dokuwiki/releases                             |

Upgrade, downgrade and switching channels go through the
[Channel Upgrade](https://github.com/filda/dokuwiki-plugin-channelupgrade) plugin. Install it in the
extension manager from `https://github.com/filda/dokuwiki-plugin-channelupgrade/archive/refs/heads/main.zip`.
It runs on upstream too, so it stays installed after switching back.

## Recovery without a working wiki

Needs a shell with `curl` and `tar` in the wiki root. Without a shell, unpack the archive locally and
upload it over FTP.

```sh
# newest dev build; an older one: pick its .tgz on the releases page
url=$(curl --silent https://api.github.com/repos/filda/dokuwiki/releases \
    | grep --max-count=1 --only-matching 'https://[^"]*/dokuwiki-dev[^"]*\.tgz')
# or upstream stable
url=https://download.dokuwiki.org/src/dokuwiki/dokuwiki-stable.tgz

curl --location --proto-redir =https --fail --output dokuwiki.tgz "$url"
tar --extract --gzip --file dokuwiki.tgz --strip-components=1
rm dokuwiki.tgz install.php
touch conf/local.php
```

- Pages, media, users, ACL and `conf/local.php` stay. The default files in `conf/` and the shipped
  pages (`wiki:*`, playground) are overwritten, as in an upgrade.
- `touch conf/local.php` invalidates the caches.
- `tar` does not delete files that the archive lacks, so files only DokuWiki NG has remain after going
  back to upstream. Upstream does not load them. While the wiki works, switch with Channel Upgrade
  instead: it deletes them by `data/dist-files.sha256`.

## Removing the installer

`install.php` and `inc/Install/` are only needed to install a new wiki, both can be deleted afterwards. An upgrade
puts `inc/Install/` back. Channel Upgrade and the commands above delete `install.php` again.
