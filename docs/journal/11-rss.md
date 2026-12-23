# 11. RSS leaves through a plugin

*23 December 2026*

RSS was the last item of the cleanup, and the plan had one line for it: delete. When its turn came, Filip
hesitated. It clearly doesn't belong in the core, but somebody may use it, and DWA is not supposed to
break wikis.

## Two features, one name

The first look at the code raised a question: why is there both a feed parser and a feed generator? Because
"RSS" in DokuWiki means two things that have nothing in common:

- **reading**: `{{rss>...}}` shows the news of another site in a page,
- **export**: `feed.php` offers the changes of the wiki to feed readers.

Each has its own library. And reading has a second user, which nobody would guess from the name: the gallery
plugin can take its pictures from a feed.

## Two steps instead of one

We could have deleted it all in one pull request. Filip wanted two:

1. **Move** both features into bundled plugins, with their libraries. Nothing changes for the wiki.
2. **Replace** the plugins by placeholders that say what is missing.

The first step looks like wasted work, since the second one throws most of it away. But it shows in the
history at which moment RSS left the core, what the intention was, and that it can live in a plugin at
all. Whoever misses it finds two working plugins there, not pieces of an old core.

`feed.php` was the hard part, because a plugin can't have an address of its own in the root of the wiki.
Filip's way out: the file stays and calls the plugin selected in the configuration. Whether that one
returns RSS, Atom or JSON is up to the plugin.

## Placeholders instead of a hole

A deleted feature usually leaves an error behind. These leave a message:

- `{{rss>...}}` says that the plugin is missing and shows the address of the feed.
- `feed.php` returns a valid feed with a single entry that says the same. Subscribers would otherwise
  only notice that it has gone quiet, if they noticed at all.
- A plugin that wants to read a feed gets an exception it can handle.

## What we learned

- **Try what happens when it's gone.** We expected a missing gallery. A test in a throwaway copy showed an
  error in place of the whole page: the plugin catches exceptions, but a missing class is an error of
  another kind, which PHP doesn't count among them. A placeholder class of a few lines fixes that.
- **Same behaviour can be measured.** We sent the same 90 requests to the version before the move and to the
  one after: every feed format, search, pages, a gallery. What differed was random tokens, times and one
  line, the new plugin in a list of plugins.
- **Not everything can move.** The settings of a plugin are stored under other names than those of the core.
  Moving the RSS settings would have made the saved values invalid, so in the first step they stayed where
  they were.
- **Look before you explain.** The code analysis complained about duplicated code, and the libraries now
  committed with the plugins were the obvious culprit. We excluded them and nothing changed. It was our own
  generated list of old PHPStan errors, where the paths had changed.
