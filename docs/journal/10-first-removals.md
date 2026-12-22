# 10. The first removals

*22–23 December 2026*

The safety net is in place, so the modernization of the code can start. It starts with deleting: code that
is gone doesn't have to be understood, tested or modernized.

It is not a rewrite. That would mean changing everything at once, adding new components, and living with a
half-finished state for a while. We refactor continuously instead: each step improves the code a little,
and after each step everything works.

## The plan

Eight steps, one at a time, each started only when Filip says so. First the parts DWA won't maintain, then
another look at the tests, and only then the refactoring itself, piece by piece. `main` must stay releasable
all the time, since whatever is merged ships the next night.

Two rules came with the plan:

- **Whoever switches must know what they lose.** Every removed feature goes into the README in the same
  pull request, with its impact and a replacement.
- **The plugins under test keep working.** 18 of our 50 still call functions that DokuWiki marked as
  deprecated years ago. Those functions stay for now, only the ones nobody calls can go.

## A warning first

Three of the plugins to delete were about logging in: through LDAP, Active Directory or a database. A
wiki that uses one of them would have switched to DWA and locked everyone out. So the first step deleted
nothing. It taught [Channel Upgrade](09-channel-upgrade.md) to stop when the switch would take away the
login or the template in use.

It works without a list of names: the plugin compares the files of the two releases. That was Filip's
idea, because DokuWiki can change its bundled plugins too, and then the same warning works on the way back.

## Five plugins

Then authldap, authad, authpdo, popularity and safefnrecode went, about 17,500 lines in one pull request.
Popularity sent usage statistics to dokuwiki.org. safefnrecode renamed files that DokuWiki
before May 2011 wrote in one of its encodings. The test databases and four PHP extensions of the development
image went with them.

The README, until then the one of DokuWiki, now says what DWA is and what it lacks.

## What we learned

- **An empty directory is a plugin.** DokuWiki takes every directory in `lib/plugins` for an installed
  plugin. After the first trial switch the files were gone, the directories stayed, and the wiki warned
  about plugins that no longer existed.
- **A name is not an identity.** If someone installs their own authldap in place of ours, an upgrade must
  not delete it, and the extension manager must not call it bundled. Both went by the name alone.
- **The same bug, one house further.** We had switched the extension manager to HTTP/1.1, because GitHub
  cuts off some answers for HTTP/1.0. Channel Upgrade has its own copy of the client, and nobody looked
  there. The next trial found it: one switch back in three failed. A fix isn't finished until you have
  searched for the copies.
- **Tests lean on what happens to be there.** Two tests of another plugin failed, because their example
  was an event that only safefnrecode listened to in the test wiki.
