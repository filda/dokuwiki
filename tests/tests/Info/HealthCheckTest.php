<?php

namespace dokuwiki\test\Info;

use dokuwiki\Info\HealthCheck;
use dokuwiki\Info\Version;
use dokuwiki\Search\Exception\IndexIntegrityException;
use dokuwiki\Search\Indexer;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @phpstan-import-type Config from HealthCheck
 * @phpstan-import-type Info from HealthCheck
 */
class HealthCheckTest extends DokuWikiTest
{
    private const ERROR = -1;
    private const INFO = 0;
    private const SUCCESS = 1;

    private string $dir;

    /** @var Config */
    private array $config;

    /** @var Info */
    private array $info;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = self::getTmpDir() . '/health/';
        io_mkdir_p($this->dir);
        file_put_contents($this->dir . 'page.txt', 'content');
        file_put_contents($this->dir . 'changes', '');
        file_put_contents($this->dir . 'VERSION', '2026-12-29');
        $this->config = [
            'changelog' => $this->dir . 'changes',
            'authtype' => 'authplain',
            'allowdebug' => 0,
        ];
        $this->info = [
            'isadmin' => true,
            'ismanager' => true,
            'userinfo' => ['name' => 'Jane Doe', 'grps' => ['user', 'admin']],
            'perm' => AUTH_ADMIN,
            'filepath' => $this->dir . 'page.txt',
            'writable' => true,
        ];
    }

    protected function tearDown(): void
    {
        \TestUtils::rdelete($this->dir);
        parent::tearDown();
    }

    /**
     * @param array{php?: string, memory?: int, locale?: string, time?: int|null, index?: Indexer} $environment
     * @return array<string, int> the level of each message
     */
    private function check(array $environment = [], ?string $configDirectory = null): array
    {
        $environment += [
            'php' => '8.4.0',
            'memory' => 134_217_728,
            'locale' => 'C.UTF-8',
            'time' => time(),
            'index' => $this->indexer(false),
        ];
        $check = new
        /**
         * @phpstan-import-type Config from HealthCheck
         * @phpstan-import-type Info from HealthCheck
         */
        class (
            $environment,
            $this->config,
            $this->info,
            new Version($this->dir, '58'),
            $configDirectory ?? $this->dir,
            $this->dir . 'users.auth.php'
        ) extends HealthCheck {
            /**
             * @param array{php: string, memory: int, locale: string, time: int|null, index: Indexer} $environment
             * @param Config $conf
             * @param Info $info
             */
            public function __construct(
                private readonly array $environment,
                array $conf,
                array $info,
                Version $version,
                string $configDirectory,
                string $usersFile
            ) {
                parent::__construct($conf, $info, 'jane', $version, $configDirectory, $usersFile);
            }

            protected function phpVersion(): string
            {
                return $this->environment['php'];
            }

            protected function memoryLimit(): int
            {
                return $this->environment['memory'];
            }

            protected function locale(): string
            {
                return $this->environment['locale'];
            }

            protected function internetTime(): ?int
            {
                return $this->environment['time'];
            }

            protected function indexer(): Indexer
            {
                return $this->environment['index'];
            }
        };

        $messages = [];
        foreach ($check->run() as [$message, $level]) {
            $messages[$message] = $level;
        }
        return $messages;
    }

    private function indexer(bool $empty): Indexer
    {
        $indexer = $this->createStub(Indexer::class);
        $indexer->method('isIndexEmpty')->willReturn($empty);
        return $indexer;
    }

    /**
     * @param array<string, int> $messages
     */
    private function assertMessage(string $start, int $level, array $messages): void
    {
        $found = array_filter(
            $messages,
            static fn(string $text) => str_starts_with($text, $start),
            ARRAY_FILTER_USE_KEY
        );
        $this->assertSame([$level], array_values($found), $start);
    }

    public function testHealthyWiki(): void
    {
        $this->assertSame([
            'DokuWiki version: Release 2026-12-29' => self::SUCCESS,
            'PHP version 8.4.0' => self::SUCCESS,
            "More than 32MB RAM (128\u{A0}MB) available." => self::SUCCESS,
            'Changelog is writable' => self::SUCCESS,
            'conf directory is writable' => self::SUCCESS,
            // the tests run without the extension
            'mb_string extension is available but will not be used' => self::INFO,
            'Valid locale C.UTF-8 found.' => self::SUCCESS,
            'Debugging support is disabled' => self::SUCCESS,
            'You are currently logged in as jane (Jane Doe)' => self::INFO,
            'You are part of the groups user, admin' => self::INFO,
            'Your current permission for this page is 255' => self::INFO,
            'The current page is writable by the webserver' => self::SUCCESS,
            'The current page is writable by you' => self::SUCCESS,
            'The search index seems to be working' => self::SUCCESS,
        ], $this->check(['time' => null]));
    }

    public function testUserDataIsShownAsText(): void
    {
        $this->info['userinfo'] = ['name' => '<b>Jane</b>', 'grps' => ['user', '<i>admin</i>']];

        $messages = $this->check();

        $this->assertArrayHasKey('You are currently logged in as jane (&lt;b&gt;Jane&lt;/b&gt;)', $messages);
        $this->assertArrayHasKey('You are part of the groups user, &lt;i&gt;admin&lt;/i&gt;', $messages);
    }

    public function testOldPhp(): void
    {
        $this->assertMessage(
            'Your PHP version is too old (8.2.1 vs. 8.3+ needed)',
            self::ERROR,
            $this->check(['php' => '8.2.1'])
        );
    }

    public function testVersionsAreOnlyForManagers(): void
    {
        $this->info['isadmin'] = false;
        $this->info['ismanager'] = false;

        $this->assertArrayNotHasKey('PHP version 8.4.0', $this->check());
        $this->assertArrayNotHasKey('DokuWiki version: Release 2026-12-29', $this->check());
        $this->assertArrayHasKey('Your PHP version is too old', $this->check(['php' => '8.2.1']));
    }

    /**
     * @return array<string, array{int, string, int}>
     */
    public static function provideMemoryLimits(): array
    {
        return [
            'unlimited' => [-1, 'PHP memory is unlimited', self::SUCCESS],
            'below 16 MB' => [8_388_608, "PHP is limited to less than 16MB RAM (8\u{A0}MB). ", self::ERROR],
            'below 20 MB' => [16_777_216, "PHP is limited to less than 20MB RAM (16\u{A0}MB), ", self::ERROR],
            'below 32 MB' => [20_971_520, "PHP is limited to less than 32MB RAM (20\u{A0}MB), ", self::INFO],
            '32 MB' => [33_554_432, "More than 32MB RAM (32\u{A0}MB) available.", self::SUCCESS],
        ];
    }

    #[DataProvider('provideMemoryLimits')]
    public function testMemoryLimit(int $limit, string $message, int $level): void
    {
        $this->assertMessage($message, $level, $this->check(['memory' => $limit]));
    }

    public function testUnknownMemoryLimit(): void
    {
        $this->assertStringNotContainsString('RAM', implode("\n", array_keys($this->check(['memory' => 0]))));
    }

    public function testMissingChangelog(): void
    {
        unlink($this->dir . 'changes');

        $this->assertStringNotContainsString('hangelog', implode("\n", array_keys($this->check())));
    }

    public function testOldChangelog(): void
    {
        $this->config['changelog_old'] = $this->dir . 'changes_old';
        $this->assertArrayNotHasKey('Old changelog exists', $this->check());

        file_put_contents($this->dir . 'changes_old', '');
        $this->assertMessage('Old changelog exists', self::INFO, $this->check());
    }

    public function testChangelogImport(): void
    {
        file_put_contents($this->dir . 'changes_import_ok', '');
        $this->assertMessage('Old changelog imported', self::SUCCESS, $this->check());

        file_put_contents($this->dir . 'changes_importing', '');
        $this->assertMessage('Importing old changelog now.', self::INFO, $this->check());

        file_put_contents($this->dir . 'changes_failed', '');
        $this->assertMessage('Importing old changelog failed', self::ERROR, $this->check());
    }

    public function testMissingConfigDirectory(): void
    {
        $this->assertMessage(
            'conf directory is not writable',
            self::ERROR,
            $this->check(configDirectory: $this->dir . 'missing/')
        );
    }

    public function testPlainUsers(): void
    {
        $this->config['authtype'] = 'plain';
        $this->assertMessage('conf/users.auth.php is not writable', self::INFO, $this->check());

        file_put_contents($this->dir . 'users.auth.php', '');
        $this->assertMessage('conf/users.auth.php is writable', self::SUCCESS, $this->check());
    }

    public function testLocale(): void
    {
        $this->assertMessage('No valid locale is set', self::ERROR, $this->check(['locale' => '']));
        $this->assertMessage(
            'Your locale <code>&lt;C&gt;</code> seems not to be a UTF-8 locale',
            self::INFO,
            $this->check(['locale' => '<C>'])
        );
    }

    public function testDebugging(): void
    {
        $this->config['allowdebug'] = 1;

        $this->assertMessage('Debugging support is enabled.', self::ERROR, $this->check());
    }

    public function testAnonymousReader(): void
    {
        $this->info['userinfo'] = null;
        $this->info['writable'] = false;
        $messages = $this->check();

        $this->assertMessage('You are currently not logged in', self::INFO, $messages);
        $this->assertMessage('The current page is not writable by you', self::ERROR, $messages);
    }

    public function testMissingPage(): void
    {
        $this->info['filepath'] = $this->dir . 'new.txt';
        $this->assertMessage('The current page can be created by the webserver', self::SUCCESS, $this->check());

        $this->info['filepath'] = $this->dir . 'missing/new.txt';
        $this->assertMessage('The current page is not writable by the webserver', self::ERROR, $this->check());
    }

    public function testSearchIndex(): void
    {
        $this->assertMessage(
            'The search index is empty.',
            self::INFO,
            $this->check(['index' => $this->indexer(true)])
        );

        $corrupted = $this->createStub(Indexer::class);
        $corrupted->method('checkIntegrity')->willThrowException(new IndexIntegrityException());
        $this->assertMessage('The search index is corrupted.', self::ERROR, $this->check(['index' => $corrupted]));
    }

    public function testClock(): void
    {
        $this->assertMessage(
            "Your server's clock seems to be out of sync!",
            self::INFO,
            $this->check(['time' => time() + 100])
        );
        $this->assertMessage('Server time seems to be okay.', self::SUCCESS, $this->check());
    }
}
