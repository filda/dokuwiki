# 16. From functions to classes

*27 December 2026 – 2 January 2027*

After [the first round of tests](04-coverage.md), much of the code that was still not covered had one thing in
common: a test could not reach it. The command line tools and the scripts in `lib/exe/` did their work as soon
as they were loaded, and some of them ended with `exit`. Most of the rest of the old core was about 400 global
functions, and half of them read global variables. To test more, we had to move code first.

## Scripts first

The first eight steps were about coverage: the tools in `bin/`, the scripts that send CSS, JavaScript and media,
the installer, and the check of the wiki. Each script became a few lines that create a class and call it. The
addresses and commands stayed the same. Coverage went from 77.9 % to 83.1 %.

## Then the functions

The functions in `inc/` were mostly tested already, so the number would hardly move. Here the goal was to get
rid of the globals. We went file by file, from the small ones that everything else uses up to `template.php`.

Every function kept its name and became a wrapper. Plugins and templates call these functions, and we only know
some of them. The wrapper reads the globals and passes them to the class, and it does so on every call, because
plugins change them while the page is being built.

It took 25 pull requests in seven days, and coverage ended at 84.7 %. The four biggest files have half the lines
they had before.

## How to review a move

A thousand moved lines look like a thousand new ones, and a change can hide among them. The rules for these pull
requests grew from Filip's reviews:

1. **Move and change are separate commits.** The first pull request mixed them, and Filip had to ask what else
   had changed.
2. **The tests come first.** They call the global functions and pass on the old code. After the move they have
   to pass with the same asserts.
3. **No rewrites.** In one of the later pull requests, Claude had also tidied up a function while moving it.
   Filip expected a moved function and got a new one to review. Since then the last commit contains only what
   removes the globals.

For most of the steps we also ran the old and the new version side by side and compared their answers to the
same requests, in the end about 150 of them. Only random tokens and timestamps were allowed to differ.

## What is left

Some classes still use globals. Plugins put their table of contents into `$TOC`, an event passes `$ACT` on so
that plugins can change it, and the full screen media manager loads a script that sets a handful of them. These
are interfaces, and a move can't change them. The parser and the old deprecated functions were not touched at
all.

## What we learned

- **Coverage is a good reason to start and a bad one to stop.** Two thirds of the work added less than two
  points. It was still the more useful part, because a class that gets its settings from outside can be tested
  with any settings.
- **Moving code is the best way to read it.** We found more than a dozen old bugs on the way. They went on the
  list for upstream. The first few we fixed right in the move, the later ones in pull requests of their own.
- **A file can be more than its code.** The cache of the CSS is thrown away when `css.php` changes. After the
  move, the code was elsewhere, and an upgraded wiki would have kept its old styles. The cache now watches the
  new files.
- **A plugin can use a script as a library.** `dw2pdf` loads `css.php` only to call three of its functions. We
  know only because we searched the plugins under test before deleting anything.
- **New tests bring new bugs too.** A few of ours failed only now and then. One decrypted a text with a wrong
  key and expected nothing, but about once in 256 runs a wrong key gives something. Another one depended on a
  constant that a different test had defined. Random order finds such tests, just not on the day you write them.
- **Parallel work needs parts that don't touch.** Up to five pull requests waited at the same time. They
  collided almost only in the baselines of PHPStan and phpcs, and a small script could put those together entry
  by entry.
- **Rules come from reviews.** None of the three was there at the start. Each was written down after a review
  had shown that it was missing.
