<?php

namespace dokuwiki\Info;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Search\Exception\IndexIntegrityException;
use dokuwiki\Search\Indexer;

/**
 * Sanity checks of the wiki for do=check
 *
 * Each check yields messages with their level, see msg()
 *
 * @phpstan-type Messages iterable<array{string, int}>
 * @phpstan-type Config array{changelog: string, changelog_old?: string, authtype: string, allowdebug: int|bool}
 * @phpstan-type Info array{
 *     isadmin: bool,
 *     ismanager: bool,
 *     userinfo?: array{name: string, grps: string[]}|null,
 *     perm: int,
 *     filepath: string,
 *     writable: bool
 * }
 */
class HealthCheck
{
    protected const ERROR = -1;
    protected const INFO = 0;
    protected const SUCCESS = 1;

    protected const MIN_PHP = '8.3.0';

    /**
     * @param Config $conf
     * @param Info $info the global $INFO of the current page
     * @param string $user the current user
     * @param string $configDirectory
     * @param string $usersFile the users of the plain authentication
     */
    public function __construct(
        protected readonly array $conf,
        protected readonly array $info,
        protected readonly string $user,
        protected readonly Version $version,
        protected readonly string $configDirectory,
        protected readonly string $usersFile
    ) {
    }

    /**
     * Run a few sanity checks
     *
     * @return Messages
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function run(): iterable
    {
        yield from $this->checkVersions();
        yield from $this->checkMemory();
        yield from $this->checkChangelog();
        yield from $this->checkConfig();
        yield from $this->checkUtf8();
        yield from $this->checkLocale();
        yield from $this->checkDebug();
        yield from $this->checkUser();
        yield from $this->checkPage();
        yield from $this->checkIndex();
        yield from $this->checkTime();
    }

    /**
     * @return Messages
     */
    protected function checkVersions(): iterable
    {
        $php = $this->phpVersion();
        $isOld = version_compare($php, self::MIN_PHP, '<');

        if ($this->info['isadmin'] || $this->info['ismanager']) {
            yield ['DokuWiki version: ' . $this->version->getString(), self::SUCCESS];
            if ($isOld) {
                yield ["Your PHP version is too old ($php vs. 8.3+ needed)", self::ERROR];
            } else {
                yield ["PHP version $php", self::SUCCESS];
            }
        } elseif ($isOld) {
            yield ['Your PHP version is too old', self::ERROR];
        }
    }

    /**
     * @return Messages
     */
    protected function checkMemory(): iterable
    {
        $limit = $this->memoryLimit();
        $size = filesize_h($limit);

        if ($limit === 0) {
            return;
        }
        if ($limit === -1) {
            yield ['PHP memory is unlimited', self::SUCCESS];
        } elseif ($limit < 16_777_216) {
            yield [
                "PHP is limited to less than 16MB RAM ($size). Increase memory_limit in php.ini",
                self::ERROR,
            ];
        } elseif ($limit < 20_971_520) {
            yield [
                "PHP is limited to less than 20MB RAM ($size), you might encounter problems with bigger pages. " .
                'Increase memory_limit in php.ini',
                self::ERROR,
            ];
        } elseif ($limit < 33_554_432) {
            yield [
                "PHP is limited to less than 32MB RAM ($size), but that should be enough in most cases. " .
                'If not, increase memory_limit in php.ini',
                self::INFO,
            ];
        } else {
            yield ["More than 32MB RAM ($size) available.", self::SUCCESS];
        }
    }

    /**
     * @return Messages
     */
    protected function checkChangelog(): iterable
    {
        $changelog = $this->conf['changelog'];
        if (is_writable($changelog)) {
            yield ['Changelog is writable', self::SUCCESS];
        } elseif (file_exists($changelog)) {
            yield ['Changelog is not writable', self::ERROR];
        }

        if (isset($this->conf['changelog_old']) && file_exists($this->conf['changelog_old'])) {
            yield ['Old changelog exists', self::INFO];
        }

        if (file_exists($changelog . '_failed')) {
            yield ['Importing old changelog failed', self::ERROR];
        } elseif (file_exists($changelog . '_importing')) {
            yield ['Importing old changelog now.', self::INFO];
        } elseif (file_exists($changelog . '_import_ok')) {
            yield ['Old changelog imported', self::SUCCESS];
            if (!plugin_isdisabled('importoldchangelog')) {
                yield ['Importoldchangelog plugin not disabled after import', self::ERROR];
            }
        }
    }

    /**
     * @return Messages
     */
    protected function checkConfig(): iterable
    {
        if (is_writable($this->configDirectory)) {
            yield ['conf directory is writable', self::SUCCESS];
        } else {
            yield ['conf directory is not writable', self::ERROR];
        }

        if ($this->conf['authtype'] === 'plain') {
            if (is_writable($this->usersFile)) {
                yield ['conf/users.auth.php is writable', self::SUCCESS];
            } else {
                yield ['conf/users.auth.php is not writable', self::INFO];
            }
        }
    }

    /**
     * @return Messages
     */
    protected function checkUtf8(): iterable
    {
        if (!function_exists('mb_strpos')) {
            yield ['mb_string extension not available - PHP only replacements will be used', self::INFO];
        } elseif (defined('UTF8_NOMBSTRING')) {
            yield ['mb_string extension is available but will not be used', self::INFO];
        } else {
            yield ['mb_string extension is available and will be used', self::SUCCESS];
        }

        if (!UTF8_PREGSUPPORT) {
            yield ['PHP is missing UTF-8 support in Perl-Compatible Regular Expressions (PCRE)', self::ERROR];
        }
        if (!UTF8_PROPERTYSUPPORT) {
            yield [
                'PHP is missing Unicode properties support in Perl-Compatible Regular Expressions (PCRE)',
                self::ERROR,
            ];
        }
    }

    /**
     * @return Messages
     */
    protected function checkLocale(): iterable
    {
        $locale = $this->locale();
        if ($locale === '') {
            yield ['No valid locale is set for your PHP setup. You should fix this', self::ERROR];
        } elseif (stripos($locale, 'utf') === false) {
            yield [
                'Your locale <code>' . hsc($locale) . '</code> seems not to be a UTF-8 locale, ' .
                'you should fix this if you encounter problems.',
                self::INFO,
            ];
        } else {
            yield ['Valid locale ' . hsc($locale) . ' found.', self::SUCCESS];
        }
    }

    /**
     * @return Messages
     */
    protected function checkDebug(): iterable
    {
        if ($this->conf['allowdebug']) {
            yield [
                'Debugging support is enabled. If you don\'t need it you should set $conf[\'allowdebug\'] = 0',
                self::ERROR,
            ];
        } else {
            yield ['Debugging support is disabled', self::SUCCESS];
        }
    }

    /**
     * @return Messages
     */
    protected function checkUser(): iterable
    {
        if (empty($this->info['userinfo']['name'])) {
            yield ['You are currently not logged in', self::INFO];
            return;
        }
        $user = hsc($this->user);
        $name = hsc($this->info['userinfo']['name']);
        yield ["You are currently logged in as $user ($name)", self::INFO];
        yield ['You are part of the groups ' . hsc(implode(', ', $this->info['userinfo']['grps'])), self::INFO];
    }

    /**
     * @return Messages
     */
    protected function checkPage(): iterable
    {
        yield ['Your current permission for this page is ' . $this->info['perm'], self::INFO];

        $file = $this->info['filepath'];
        if (file_exists($file) && is_writable($file)) {
            yield ['The current page is writable by the webserver', self::SUCCESS];
        } elseif (!file_exists($file) && is_writable(dirname($file))) {
            yield ['The current page can be created by the webserver', self::SUCCESS];
        } else {
            yield ['The current page is not writable by the webserver', self::ERROR];
        }

        if ($this->info['writable']) {
            yield ['The current page is writable by you', self::SUCCESS];
        } else {
            yield ['The current page is not writable by you', self::ERROR];
        }
    }

    /**
     * Check for corrupted search index
     *
     * @return Messages
     */
    protected function checkIndex(): iterable
    {
        $faq = '<a href="https://www.dokuwiki.org/faq:searchindex">faq:searchindex</a>';
        $indexer = $this->indexer();
        try {
            $indexer->checkIntegrity();
            if (!$indexer->isIndexEmpty()) {
                yield ['The search index seems to be working', self::SUCCESS];
            } else {
                yield [
                    "The search index is empty. See $faq for help on how to fix the search index. If the default " .
                    'indexer isn\'t used or the wiki is actually empty this is normal.',
                    self::INFO,
                ];
            }
        } catch (IndexIntegrityException) {
            yield [
                'The search index is corrupted. It might produce wrong results and most probably needs to be ' .
                "rebuilt. See $faq for ways to rebuild the search index.",
                self::ERROR,
            ];
        }
    }

    /**
     * Rough time check
     *
     * @return Messages
     */
    protected function checkTime(): iterable
    {
        $time = $this->internetTime();
        if ($time === null) {
            return;
        }
        $diff = $time - time();
        if (abs($diff) < 4) {
            yield ["Server time seems to be okay. Diff: {$diff}s", self::SUCCESS];
        } else {
            yield [
                "Your server's clock seems to be out of sync! " .
                "Consider configuring a sync with a NTP server. Diff: {$diff}s",
                self::INFO,
            ];
        }
    }

    protected function phpVersion(): string
    {
        return PHP_VERSION;
    }

    /**
     * @return int in bytes, 0 when unknown, -1 for no limit
     */
    protected function memoryLimit(): int
    {
        return (int)php_to_byte((string)ini_get('memory_limit'));
    }

    protected function locale(): string
    {
        return (string)setlocale(LC_ALL, '0');
    }

    protected function indexer(): Indexer
    {
        return new Indexer();
    }

    /**
     * @return int|null the timestamp from the answer of a server, null when there was none
     */
    protected function internetTime(): ?int
    {
        $http = new DokuHTTPClient();
        $http->max_redirect = 0;
        $http->timeout = 3;
        $http->sendRequest('https://www.dokuwiki.org', '', 'HEAD');

        return isset($http->resp_headers['date']) ? (int)strtotime($http->resp_headers['date']) : null;
    }
}
