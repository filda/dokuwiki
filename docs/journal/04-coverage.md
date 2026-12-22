# 4. Coverage

*16–19 December 2026*

The first measurement said 46 % of lines, very unevenly: the parser was well covered, the user interface
and the admin plugins hardly at all. For the code we plan to keep, it was 57 %.

That distinction decided what to test. Mail, RSS, LDAP and database logins are likely to go, so they got
no new tests. The rest was covered area by area: login and access rights, pages and files, actions, the
remote API, then the bundled plugins. The code we plan to keep ended at about 79 %.

This is work an AI is good at: reading an old function, listing its odd cases and writing a test for each.
The rule was to test what the code does today, even when that is wrong. Bugs went to a separate list and
were not fixed on the way, so the tests still describe DokuWiki and not our idea of it. The list grew to
dozens of entries.

## What we learned

- **Tests used the developer's wiki.** A test server started inside the container picked up the settings
  of the dev wiki and wrote into its data.
- **Tests depended on each other.** In random order some failed, because they shared pages, users or
  cached values. We fixed them and kept the order random.
- **A test that couldn't fail.** It checked that every setting has a page on dokuwiki.org, but treated a
  missing page as success.
- **The same test took 25 minutes.** It downloaded 105 pages, 14 seconds locally but very slow from
  GitHub. It now asks a local stand-in, and tests that need the internet no longer run on pull requests.
