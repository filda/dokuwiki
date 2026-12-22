# 7. Cleaning up the repository

*19–20 December 2026*

DokuWiki's repository doubles as an installation: clone it into a web server and it runs. That made sense
before Composer existed. The price was libraries committed to git, and a second `composer.json` for the
tests, because development tools must not end up among those libraries.

We split the source from the product, in three steps:

1. `_test/` moved into `tests/`, next to the browser tests.
2. The two `composer.json` files became one, and `vendor/` left git. That commit removes over 200,000
   lines.
3. The release build installs the libraries and adds them to the archive, so users get the same as before.

The proof was a comparison: an archive built the new way had the same files as one built the old way,
apart from generated autoload files and one stray config file.

## What we learned

- **The move could have waited.** Merging the `composer.json` files and dropping `vendor/` prepared the
  release build. Renaming `_test/` didn't help anything at that point, we were just impatient. It touched
  over 400 files and every path that pointed to them, for a nicer name. A better time would have been
  after the releases worked, right before the refactoring.
- **Removed from git isn't removed from the product.** Upgrades delete the files listed in
  `data/deleted.files`, a list generated from git. It would have named every library, and upgrades would
  have deleted them. The generator now skips `vendor/`.
- **Our tests were in the release archives.** Nobody had excluded the new browser tests, or the Docker
  files. The build now fails when something like that gets in, or when something important is missing.
- **Paths hide everywhere.** CI filters, baselines and the autoloader all knew the old directory. One
  was missed: Infection looks for its bootstrap file relative to the working directory, and we found out
  at the next full run.
- **Old commits still contain `vendor/`.** Switching to one and back deletes the installed libraries.
  `composer install` brings them back.
