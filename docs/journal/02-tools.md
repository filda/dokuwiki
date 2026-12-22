# 2. Tools before changes

*14–19 December 2026*

The temptation was to start fixing the code right away. But old code hides behavior that somebody relies
on, so the tools came first.

## Docker and CI

`docker compose up` starts a wiki with a test user, and the same setup runs PHPUnit and Playwright. CI
doesn't use the Docker image, but it reads the PHP extensions and `php.ini` from the same files, so the
two can't drift apart.

Every push gets a fast check on one PHP version. The slow part (PHP 8.3 to 8.6, Windows, browser tests)
ran at night, and later moved into the nightly dev release.

## Baselines

PHPStan's error count depends on how strict you ask it to be:

| Level  | 0  | 5   | 6     | 9     | 10     |
|--------|----|-----|-------|-------|--------|
| Errors | 30 | 834 | 3,070 | 4,737 | 53,875 |

Claude suggested level 5 for the old code and level 9 for new code only. Filip objected that we would be
working in the old code for a long time, and he was right. With a baseline, level 9 costs nothing up
front: known errors are silenced, new ones fail, and a fixed one must leave the baseline. It can only
shrink.

Adding the tests to the analysis raised it to 7,682. phpcs got a baseline the same way. Later came a ban
on the `@` operator, a report of deprecated calls, and oxlint and oxfmt for JavaScript.

## What we learned

- **PHPStan passed locally and ran out of memory in CI.** It loads plugin tests through DokuWiki's
  autoloader, which didn't find their base class. The error handler then tried to log that, failed, and
  logged the failure. Locally, running as root and a warm cache hid it.
- **Reproducing it took down the whole machine.** Claude ran the broken state with 12 workers of 2 GB
  each, and the WSL virtual machine died. Since then: one worker and a low memory limit when chasing a
  memory problem.
- **One task at a time.** Claude finished several tasks before Filip could review the first, and he had
  to pick the changes apart. Now each one waits for its review and commit.
