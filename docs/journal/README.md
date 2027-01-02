# Diabolicite Wikiarum Ars Furcandi

*Fildo's Grimoire of Diabolicite Forking*

How a fork of DokuWiki turns into DWA: what we did, in what order, and what we learned. The git history has
the details, this has the reasons.

"We" are Filip and Claude, an AI. Filip sets the direction, decides, reviews and merges. Claude analyzes,
proposes, and writes most of the code and tests, and this grimoire. That shapes the project: big tedious
jobs become cheap, so the safety net can be far denser than one person would build in the evenings. It
also brings its own kind of mistakes, and they are in here too.

One chapter per topic, in the order the topics started. They overlap in time. A bigger change, a finished
part or a problem worth remembering gets a new one.

1. [A fork and a new name](01-fork-and-name.md) (14–15 December 2026)
2. [Tools before changes](02-tools.md): Docker, CI, PHPStan and phpcs (14–19 December)
3. [PHPUnit 9 to 12](03-phpunit.md), one major version at a time (15–16 December)
4. [Coverage](04-coverage.md): writing the missing tests (16–19 December)
5. [Mutation testing](05-mutation-testing.md): do the tests notice a bug? (17–22 December)
6. [Plugins and templates](06-extensions.md) of other people under test (17–22 December)
7. [Cleaning up the repository](07-repository.md): `tests/`, one `composer.json`, no `vendor/` (19–20 December)
8. [Releases and compatible data](08-releases.md) (20–22 December)
9. [Channel Upgrade](09-channel-upgrade.md): switching a wiki to DWA and back (20–22 December)
10. [The first removals](10-first-removals.md): five plugins, and a warning before them (22–23 December)
11. [RSS leaves through a plugin](11-rss.md): moved first, replaced by placeholders second (23 December)
12. [Updating the libraries](12-dependencies.md), and Dependabot to watch them (24 December)
13. [A smaller core](13-small-core.md): what else can go, and the sitemap as a plugin (24 December)
14. [News from upstream](14-upstream.md): pick, don't merge (25 December)
15. [Upstream moves too](15-upstream-classes.md): new classes, and why we want the features too (29–31 December)
16. [From functions to classes](16-functions-to-classes.md): tests need something to hold on to (27 December – 2 January)
17. [Merge after all](17-merge-after-all.md): zero commits behind, and a guard for what comes back (31 December – 2 January)
