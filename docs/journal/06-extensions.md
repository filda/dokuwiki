# 6. Plugins and templates

*17–19 December 2026*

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

- **Some plugins are broken already.** They are marked `broken` with the reason, and the test expects
  them to fail. When one starts to work, we hear about it.
- **Real pages are a tempting test set.** We decided against it: a wiki collects things that don't belong
  in a public repository. A script only counted which plugin syntax is used, and the example pages were
  written from that.
- **Popular doesn't mean testable.** We left out plugins that need an extra program, a database or one
  particular template.
- **The names were confusing.** The sets began as one text file, became "used" and "popular", and ended as
  "primary" and "popular" in one JSON file. It paid off later: releases ship it as a compatibility list.
