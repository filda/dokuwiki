# 9. Channel Upgrade

*20–22 December 2026*

The idea is from the first day: DokuWiki has an Upgrade plugin that downloads a release and copies it over
the wiki. Point it at our releases, and any wiki can move to DWA with a few clicks. Point it back, and it
returns.

So we forked it as
[Channel Upgrade](https://github.com/filda/dokuwiki-plugin-channelupgrade). It runs on both DokuWiki and
DWA and doesn't replace the original. It can:

- choose a channel and a release, also an older one after a confirmation,
- delete what the new release no longer has, but only files that came with the old one and were not
  changed, and never data, configuration or plugins,
- warn before the switch about plugins that are known to be broken there.

Every dev build now goes through the whole trip before it is published: install DokuWiki, switch to the
new build, switch back, and check the pages, the files and the error log each time. For the day when the
wiki doesn't start at all, there is a [recovery guide](../upgrade-and-recovery.md) that needs only `curl`
and `tar`.

On 22 December Filip switched his own wiki to a dev build and back, with the plugin. Both ways worked; the
run turned up the last three problems below.

## What we learned

- **Downloads were cut short, for two reasons.** The plugin sometimes stopped reading an encrypted
  connection too early. And GitHub itself cuts off freshly generated archives for clients that speak
  HTTP/1.0, which DokuWiki does by default. The connection closes politely and nothing reports an error.
  In our test, 8 of 10 installations of one plugin failed, and none after switching to HTTP/1.1. Trying
  again later often helped, which made it look random.
- **Two plugins, one class.** Composer names its autoloader class after a hash, and the fork had inherited
  it. With both plugins installed, the admin page crashed.
- **The last step ran in another program.** After a switch, the form comes from the old version and is
  processed by the new one. They compute the security token differently, so every switch ended with an
  error, although it had worked.
- **Too many warnings are no warning.** Most plugins on dokuwiki.org don't declare the newest release, so
  nearly every one got a warning and the broken ones got lost. Summing them up in one line was hard to
  read too. Now each plugin has its own line again, sorted by severity: broken ones as errors, the rest
  as warnings or plain notes.
