# 15. Upstream moves too

*29–31 December 2026*

Four days after the [first batch](14-upstream.md), the weekly job opened its first issue: nine new commits.
Three were marked as security, and three belonged to something bigger. Upstream had started to modernize the
same old code that we are working on.

## Fixes first

The security fixes and the bug fixes went into two pull requests, one for each kind. Claude proposed
to leave out two new features: a `Session` class around PHP's session functions, and a `User` class with a
cache of user data.

It didn't last a day. Two of the bug fixes were written on top of the new `User` class, so we had to
port them by hand, and one of them only in part.

## Then the rest

Filip looked at the two classes. We would have wrapped the session the same way. The user classes are not
pretty, but they go in the right direction. So both came over as well.

That also settled what we want from upstream: new features just as much as fixes. What we don't pick are changes
to parts that DWA no longer has. Translations are still an open question.

Upstream's code stays exactly as it is, even where it doesn't meet our standards. What phpcs and PHPStan
complain about goes into the baselines. A corrected copy would conflict with every later change.

## What we learned

- **Skipping is not free.** The commit you leave out is the one that the next fix builds on. With two fixes ported
  by hand on the first day, it was easy to see where that would lead.
- **Upstream is not only a source of fixes.** It cleans up the same corners as we do. Each class we take over is
  one we don't have to write, and one less difference between us.
- **New features bring new bugs.** The new cache wrote password hashes into files, a second copy outside the
  users file. No DokuWiki release had it yet, which is the best moment to report a bug. We fixed it here, and
  Filip sent the patch to upstream.
- **A report can find more than its bug.** Upstream took the patch within a day, and while at it found a typo with
  a similar effect in `authpdo`. That one was older and already released. We had missed it, because DWA
  no longer has the plugin.
- **A cache changes the tests as well.** User data now survives from one test to the next. Our tests run in
  random order, so some would have failed only now and then. The setup clears the cache before each test.
- **Two refactorings at once collide.** While these pull requests waited, our own work on the same files was
  merged, and both had to be rebased. Small pull requests and quick merges help more than clever planning.
- **"Nobody uses it" needs a second look.** Before the fix, Filip wanted proof that nothing reads the hash
  from the user data. Nothing in the core and in the plugins under test does. But the value was
  older than the new cache, so a plugin we don't know could have relied on it for years.
