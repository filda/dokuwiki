# 13. A smaller core

*24 December 2026*

The cleanup from the plan was done, but [RSS](11-rss.md) had shown that a feature can leave the core without
disappearing. Filip wants to take that as far as it goes: everything that can live outside the core should.

## A list to go through

Claude went through the core, looked for parts that hold together on their own, and checked which of the
plugins and templates under test use them. The result was a numbered list in three groups: delete, move into
a plugin, leave alone for now. Then we took it item by item, and each got its own answer:

- **Revert Manager** found spam in recent changes and reverted many pages at once. That makes sense in a
  wiki where anyone can write. Filip has never used it, so it went.
- **jQuery from a CDN** let the browser load jQuery from somebody else's server. Hardly anyone wants that
  today. It went too.
- **Two parser modes** had not been used since 2005. Gone.
- **The web manifest**, a small file that lets a phone install the wiki as an app, was on the list as well.
  It stayed. Filip misses an offline mode in DokuWiki, and such a plugin would start from this file.

## The sitemap moves out

The first item to move was the sitemap, a list of pages for search engines. It became the bundled plugin
`xmlsitemap`. The address, the setting and the file are the same as before.

RSS needed a new interface in the core. The sitemap needed none: DokuWiki already lets plugins handle an
address and run tasks in the background. The core only lost code.

It doesn't have a placeholder either. The plugin does the whole job, and who doesn't want it can remove it.

E-mail subscriptions and the remote API are next on the list. Other plugins use both, so they will be harder.

## What we learned

- **"Not used" is a question, not an answer.** By the code alone, the manifest looked as useless as the rest.
  Only the person who runs a wiki knows what they miss in it.
- **One name, two features, again.** Like RSS, "sitemap" means two things in DokuWiki: the file for search
  engines and the page with the tree of all pages. Filip asked which one was leaving before anything moved.
  The tree stays.
- **In a plugin, order matters.** The core sends the sitemap after all plugins had their say, so one of them
  can still deny the request. A plugin is just one of many, and has to ask to be the last. In the background it
  is the other way round: it has to be the first, or other plugins would get their turn before it.
- **A class name is a promise.** Plugins can add their own entries to the sitemap, and for that they create an
  object of a core class. The class moved, so its old name still has to work.
- **Removed things leave traces.** While adding the new plugin to `.gitignore`, we found the Revert Manager
  still listed there, a few hours after it was gone.
