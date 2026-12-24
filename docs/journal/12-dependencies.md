# 12. Updating the libraries

*24 December 2026*

Composer reported 13 security advisories, all for phpseclib, the library that encrypts stored passwords.
The fix was one small version away, so it became a task between two bigger ones. While we were at it, we
looked at everything else that DWA takes from others.

## What we updated and what not

Whatever had a compatible new version got it: phpseclib, the library that unpacks extensions, jQuery, and the
tools for tests and code analysis.

New major versions stayed out. jQuery 4 could break plugins, and that is a decision, not an update. PHPUnit 13
needs PHP 8.4, while DWA still runs on 8.3.

With phpseclib the version number was the easy part. What a wiki encrypted with the old version must be
readable with the new one. So we encrypted a set of texts before the update and decrypted them after it.

## Someone to watch it

Nobody had noticed the advisories earlier, because nobody was told: Dependabot was off. It now reports
security problems when they appear and offers the other updates once a month, in a few groups, so that they
don't bury us in pull requests.

It doesn't see everything. jQuery is copied into the repository, so we have to watch it ourselves.

## What we learned

- **A tool can stop working and still say OK.** The new Rector, which rewrites old PHP code, emptied the rule
  sets our configuration used. It says so in a warning, but among several others we were used to, and it ends
  with a green OK. PHPStan made us look: one of the old errors we had listed as known was suddenly gone.
  After the fix, the old and the new version both wanted to change 82 files.
- **An error that disappears is news too.** It is tempting to regenerate the list of known errors and move
  on. First find out why it got shorter.
- **An update script doesn't know about your changes.** The one for jQuery also downloads translations of the
  calendar. It would have overwritten the corrected Hungarian ones and deleted one file.
- **Some versions belong together.** The browser tests need the same version of Playwright in the npm package and
  in the Docker image. Dependabot now updates both in one pull request.
