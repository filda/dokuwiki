# 1. A fork and a new name

*14–15 December 2026*

DokuWiki has a lot going for it: plain text files, no database, easy backups, hundreds of plugins, and
upgrades that just work. The code is another story. It has grown for over twenty years around global
variables, global functions and HTML glued together from strings.

A rewrite from scratch would lose the plugins, and probably the data too. So we forked, with a few rules:

- **The data stays compatible.** A wiki must be able to move to DWA and back to DokuWiki.
- **No database**, not even SQLite.
- **Plugins matter.** Some will need changes, but dropping the ecosystem is not an option.
- **Safety net first.** No refactoring until the tests can tell us what we broke.

## The fork

It is an ordinary GitHub fork. `upstream` is an untouched mirror of DokuWiki, `main` is ours. The mirror
gives us fixes to pick from and a reference to compare behavior with.

The minimum PHP version went up to 8.3, because support for 8.2 was about to end.

## The name

The GPL lets anyone fork the code, but it says nothing about the name. A fork called "DokuWiki
Something" would look official, so it needed its own.

**DWA** is Polish for "two". It can also hint at DokuWiki, but we don't spell it out. The logo is `dwa_`
in a monospaced font with a cursor at the end, after we rejected sketches that looked like a copy icon,
a VHS rewind button and a TV station. DokuWiki names its releases after Discworld characters. Ours may
get the years of the Discworld calendar.

The license stays "GPL version 2 or later". The "or later" is useful: it leaves the door open to
libraries under Apache 2.0, which only fit with version 3.

## What we learned

- **Pull requests go to upstream by default.** On a fork, GitHub offers the original repository as the
  target, and one of our internal pull requests ended up there. We now always name the target:
  `gh pr create --repo filda/dokuwiki --base main`.
- **Renaming takes longer than picking a name.** For a while the project was called DokuWiki NG, and that
  name is still in a few places. The wiki itself still calls itself DokuWiki.
