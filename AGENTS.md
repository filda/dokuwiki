# Notes for AI coding agents

- A task is not done until phpcs, PHPStan and PHPUnit on the default PHP version pass (commands in DEVELOPMENT.md).
  Run the PHP version matrix and E2E only when the change makes them relevant.
- Keep data compatible with upstream DokuWiki, so a wiki can switch back: do not change the format of pages,
  media, changelogs, metadata or configuration. Store new metadata only as own keys via `p_set_metadata()`,
  persistent when it cannot be recomputed from the page. The search index and caches may change if
  `bin/indexer.php` rebuilds them.
- Take over changes from upstream as described in docs/upstream-merge.md.
