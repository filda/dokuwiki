# Contributing

## Use of AI

All use of AI in contributions must follow the
[AI Policy](AI_POLICY.md).

Contributions not following the AI Policy will be closed.

## Data compatibility

A DWA wiki must be able to switch back to upstream DokuWiki. Do not change the format of pages, media,
changelogs, metadata or configuration. New metadata goes into own keys via `p_set_metadata()`, persistent
when it cannot be recomputed from the page; upstream keeps unknown persistent keys. The search index and
caches may change if `bin/indexer.php` rebuilds them.
