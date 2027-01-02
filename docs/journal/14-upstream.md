# 14. News from upstream

*25 December 2026*

DWA goes its own way, but DokuWiki does not stand still. On Christmas Day we looked at what was new there,
found five commits, one of them a security fix, and had no process for them yet.

## Pick, don't merge

A fork usually follows its upstream by rebasing or merging. We tried both in a throwaway clone:

- **A rebase** would rewrite more than a hundred published commits, and stopped at a conflict halfway.
- **A merge** went through with four small conflicts, but it takes everything, wanted or not.

So we pick. Each new commit gets one of three answers: port it now (security), port it with the other fixes,
or skip it. `git cherry-pick -x` keeps the author and writes down where the commit came from.

The branch `upstream` moves only when a batch is finished. Its tip is therefore the list of what we have
already dealt with, and no other record is needed.

## The first batch

- **The security fix** came first: with only the right to edit, one could create pages through the API or
  by reverting. DWA had the same hole.
- **Two bug fixes** went together into a second pull request.
- **The configuration for a security scanner** was skipped. It only helps a project that signs up for the scan.
- **A Finnish translation** was skipped too, and opened a question. DWA has 73 languages besides English,
  Filip uses none of them, and deleting them would be rash. We talked about it and left it open.

From now on a weekly job lists the new commits in an issue, so that nobody has to remember to look.

## What we learned

- **A clean pick is not a finished one.** Git reported no conflict in the security fix, yet our own tests failed:
  three of them had described the old behaviour as the right one. Tests that only record what the code does
  will also defend its bugs.
- **Git doesn't know that we moved.** Changes to existing tests found their way from `_test/` to `tests/` by
  themselves. A new test file landed in the old directory, where nothing would ever run it.
- **Don't trust the label.** One of upstream's last security fixes is marked "seurity". The weekly job
  therefore searches loosely and says "maybe security". A false alarm costs a minute. Filip suggested testing
  the search on upstream's old commits, and it had missed several fixes that never mention security.
- **How you merge decides what belongs together.** Two unrelated fixes in one pull request are fine as long as
  they stay two commits. Squashed, they could only be reverted together. Filip asked why they shared
  one, and the honest answer was: convenience.

*A week later we changed our minds about merging, see [chapter 17](17-merge-after-all.md).*
