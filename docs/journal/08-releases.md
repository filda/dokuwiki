# 8. Releases and compatible data

*20–22 December 2026*

Before changing the code itself, we wanted a way to get each change into a wiki quickly, and out again.

## The rule

DWA does not change the format of pages, media, changelogs, metadata or configuration. The search index
and caches may change, since they can be rebuilt. It is one paragraph in `CONTRIBUTING.md`, and it is what
makes the way back possible.

## The channels

| Channel | What it is                                                      |
|---------|-----------------------------------------------------------------|
| latest  | a test build of every push to `main`, kept for a few days       |
| dev     | a public pre-release, made at night when `main` has new commits |
| RC      | a release candidate, as in DokuWiki                             |
| stable  | a normal release                                                |

Only the first two are in use. A dev build must pass everything we have: PHP 8.3 to 8.5 (8.6 runs too, but may still fail), Windows,
the browser tests, both plugin sets, and a real installation from the archive.

A new installation also writes down the files it consists of, with checksums. An upgrade can then tell our
files from everything the user added or changed.

## What we learned

- **"Squash" is not "merge".** Filip asked Claude to squash the commits of a branch, and Claude
  squash-merged the pull request. The change was fine and stayed, but the rule is now strict: nothing is
  merged unless Filip says so, and an ambiguous word means a question.
- **Windows, three times.** The first full run found backslashes in our new list of files. A test looked
  for a file whose name ended with a dot, which Windows drops. Another expected a link that DokuWiki
  writes differently there. The nightly run is worth its time.
- **Skipped looks like passed.** Two checks silently didn't run when another workflow called them, because
  their file filter only works for pushes and pull requests.
- **A release by accident.** The inherited workflow could have published something that looks like a
  DokuWiki release. Now you have to type `release DWA` first.
