<?php

namespace dokuwiki\Info;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Input\Input;
use dokuwiki\Search\Exception\IndexIntegrityException;
use dokuwiki\Search\Indexer;

/**
 * Sanity checks of the wiki for do=check
 */
class HealthCheck
{
    /**
     * Run a few sanity checks
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function run()
    {
        global $conf;
        global $INFO;
        /* @var Input $INPUT */
        global $INPUT;

        if ($INFO['isadmin'] || $INFO['ismanager']) {
            msg('DokuWiki version: ' . getVersion(), 1);
            if (version_compare(phpversion(), '8.3.0', '<')) {
                msg('Your PHP version is too old (' . phpversion() . ' vs. 8.3+ needed)', -1);
            } else {
                msg('PHP version ' . phpversion(), 1);
            }
        } elseif (version_compare(phpversion(), '8.3.0', '<')) {
            msg('Your PHP version is too old', -1);
        }

        $mem = php_to_byte(ini_get('memory_limit'));
        if ($mem) {
            if ($mem === -1) {
                msg('PHP memory is unlimited', 1);
            } elseif ($mem < 16_777_216) {
                msg('PHP is limited to less than 16MB RAM (' . filesize_h($mem) . ').
                Increase memory_limit in php.ini', -1);
            } elseif ($mem < 20_971_520) {
                msg('PHP is limited to less than 20MB RAM (' . filesize_h($mem) . '),
                    you might encounter problems with bigger pages. Increase memory_limit in php.ini', -1);
            } elseif ($mem < 33_554_432) {
                msg('PHP is limited to less than 32MB RAM (' . filesize_h($mem) . '),
                    but that should be enough in most cases. If not, increase memory_limit in php.ini', 0);
            } else {
                msg('More than 32MB RAM (' . filesize_h($mem) . ') available.', 1);
            }
        }

        if (is_writable($conf['changelog'])) {
            msg('Changelog is writable', 1);
        } elseif (file_exists($conf['changelog'])) {
            msg('Changelog is not writable', -1);
        }

        if (isset($conf['changelog_old']) && file_exists($conf['changelog_old'])) {
            msg('Old changelog exists', 0);
        }

        if (file_exists($conf['changelog'] . '_failed')) {
            msg('Importing old changelog failed', -1);
        } elseif (file_exists($conf['changelog'] . '_importing')) {
            msg('Importing old changelog now.', 0);
        } elseif (file_exists($conf['changelog'] . '_import_ok')) {
            msg('Old changelog imported', 1);
            if (!plugin_isdisabled('importoldchangelog')) {
                msg('Importoldchangelog plugin not disabled after import', -1);
            }
        }

        if (is_writable(DOKU_CONF)) {
            msg('conf directory is writable', 1);
        } else {
            msg('conf directory is not writable', -1);
        }

        if ($conf['authtype'] == 'plain') {
            global $config_cascade;
            if (is_writable($config_cascade['plainauth.users']['default'])) {
                msg('conf/users.auth.php is writable', 1);
            } else {
                msg('conf/users.auth.php is not writable', 0);
            }
        }

        if (function_exists('mb_strpos')) {
            if (defined('UTF8_NOMBSTRING')) {
                msg('mb_string extension is available but will not be used', 0);
            } else {
                msg('mb_string extension is available and will be used', 1);
            }
        } else {
            msg('mb_string extension not available - PHP only replacements will be used', 0);
        }

        if (!UTF8_PREGSUPPORT) {
            msg('PHP is missing UTF-8 support in Perl-Compatible Regular Expressions (PCRE)', -1);
        }
        if (!UTF8_PROPERTYSUPPORT) {
            msg('PHP is missing Unicode properties support in Perl-Compatible Regular Expressions (PCRE)', -1);
        }

        $loc = setlocale(LC_ALL, 0);
        if (!$loc) {
            msg('No valid locale is set for your PHP setup. You should fix this', -1);
        } elseif (stripos($loc, 'utf') === false) {
            msg('Your locale <code>' . hsc($loc) . '</code> seems not to be a UTF-8 locale,
                 you should fix this if you encounter problems.', 0);
        } else {
            msg('Valid locale ' . hsc($loc) . ' found.', 1);
        }

        if ($conf['allowdebug']) {
            msg('Debugging support is enabled. If you don\'t need it you should set $conf[\'allowdebug\'] = 0', -1);
        } else {
            msg('Debugging support is disabled', 1);
        }

        if (!empty($INFO['userinfo']['name'])) {
            msg(sprintf(
                "You are currently logged in as %s (%s)",
                $INPUT->server->str('REMOTE_USER'),
                $INFO['userinfo']['name']
            ), 0);
            msg('You are part of the groups ' . implode(', ', $INFO['userinfo']['grps']), 0);
        } else {
            msg('You are currently not logged in', 0);
        }

        msg('Your current permission for this page is ' . $INFO['perm'], 0);

        if (file_exists($INFO['filepath']) && is_writable($INFO['filepath'])) {
            msg('The current page is writable by the webserver', 1);
        } elseif (!file_exists($INFO['filepath']) && is_writable(dirname($INFO['filepath']))) {
            msg('The current page can be created by the webserver', 1);
        } else {
            msg('The current page is not writable by the webserver', -1);
        }

        if ($INFO['writable']) {
            msg('The current page is writable by you', 1);
        } else {
            msg('The current page is not writable by you', -1);
        }

        // Check for corrupted search index
        $indexer = new Indexer();
        try {
            $indexer->checkIntegrity();
            if (!$indexer->isIndexEmpty()) {
                msg('The search index seems to be working', 1);
            } else {
                msg(
                    'The search index is empty. See
                    <a href="https://www.dokuwiki.org/faq:searchindex">faq:searchindex</a>
                    for help on how to fix the search index. If the default indexer
                    isn\'t used or the wiki is actually empty this is normal.'
                );
            }
        } catch (IndexIntegrityException) {
            msg(
                'The search index is corrupted. It might produce wrong results and most
                    probably needs to be rebuilt. See
                    <a href="https://www.dokuwiki.org/faq:searchindex">faq:searchindex</a>
                    for ways to rebuild the search index.',
                -1
            );
        }

        // rough time check
        $http = new DokuHTTPClient();
        $http->max_redirect = 0;
        $http->timeout = 3;
        $http->sendRequest('https://www.dokuwiki.org', '', 'HEAD');

        $now = time();
        if (isset($http->resp_headers['date'])) {
            $time = strtotime($http->resp_headers['date']);
            $diff = $time - $now;

            if (abs($diff) < 4) {
                msg("Server time seems to be okay. Diff: {$diff}s", 1);
            } else {
                msg("Your server's clock seems to be out of sync!
                     Consider configuring a sync with a NTP server.  Diff: {$diff}s");
            }
        }
    }
}
