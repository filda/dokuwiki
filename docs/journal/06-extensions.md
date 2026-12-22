# 6. Plugins and templates

*17–22 December 2026*

DokuWiki's own tests don't say whether a change breaks somebody's plugin, and plugins are half the reason
to use DokuWiki. So we test them too, in a real browser.

There are two sets: 32 plugins and templates we use, and 20 popular ones we don't. Each is pinned to an
exact commit, so when a test turns red, the change is ours. Their code never enters our repository, only
the list does.

Each plugin gets an example page. The test opens it, looks for the expected output, and fails on
JavaScript errors and on log entries that point to the plugin. The first set runs under three templates.
Move, tag and discussion also get tests of real use, such as moving a page.

The plugins' own PHPUnit tests stay out, as they are written for older PHPUnit versions.

## What we learned

- **Some plugins are broken already.** They are marked `broken` with the reason. When one starts to work,
  we hear about it.
- **"Expected to fail" hides too much.** At first the test of a broken plugin could fail in any way, so a
  second problem would have gone unnoticed. Filip asked if we would notice, and we would not. Now each
  broken plugin lists its known errors, and the test fails on any other, or when a known one is gone.
- **A green test may check nothing.** A few plugins had a test that never opened their page. Once it did,
  one of them turned out to be broken. A plugin without a check of its own now fails.
- **Flaky can mean the setup, not the plugin.** One broken plugin sometimes "worked", depending on whether
  two steps of the test wiki's start fell into the same second.
- **Real pages are a tempting test set.** We decided against it: a wiki collects things that don't belong
  in a public repository. A script only counted which plugin syntax is used, and the example pages were
  written from that.
- **Popular doesn't mean testable.** We left out plugins that need an extra program, a database or one
  particular template.
- **The names were confusing.** The sets began as one text file, became "used" and "popular", and ended as
  "primary" and "popular" in one JSON file. It paid off later: releases ship it as a compatibility list.
