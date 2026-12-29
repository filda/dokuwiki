<?php

namespace dokuwiki\test\Cli;

use dokuwiki\ChangeLog\PageChangeLog;
use dokuwiki\Cli\PageCommand;
use dokuwiki\test\mock\CliLogRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use splitbrain\phpcli\Exception;

/**
 * The bundled php-cli still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class PageCommandTest extends CommandTestCase
{
    private const PAGE = 'dwpagetest:page';

    private string $workDir;

    private string $previousDir;

    /** @var list<array{string, string}> */
    private array $log = [];

    public function setUp(): void
    {
        parent::setUp();
        saveWikiText(self::PAGE, 'original', 'created');

        $this->workDir = self::getTmpDir() . '/dwpage';
        mkdir($this->workDir, 0700);
        $this->previousDir = (string)getcwd();
        chdir($this->workDir);
    }

    protected function tearDown(): void
    {
        chdir($this->previousDir);
        \TestUtils::rdelete($this->workDir);
        self::setupDataDir();
        parent::tearDown();
    }

    /**
     * Run the command as alice
     *
     * @param list<string> $arguments
     */
    private function runPageCommand(array $arguments): string
    {
        global $conf;
        $pageDir = $conf['datadir'];

        $command = null;
        try {
            return $this->runCommand(static function () use ($pageDir, &$command) {
                return $command = new class ($pageDir, false) extends PageCommand {
                    use CliLogRecorder;

                    /**
                     * @param \Throwable|string $error
                     * @param array<string, mixed> $context
                     */
                    public function fatal($error, array $context = []): never
                    {
                        throw new Exception(is_string($error) ? $error : $error->getMessage());
                    }

                    /** @inheritdoc */
                    protected function fail(string $message): never
                    {
                        throw new Exception($message);
                    }
                };
            }, ['--user', 'alice', ...$arguments]);
        } finally {
            $this->log = $command->log ?? [];
        }
    }

    private function lockAs(string $user): void
    {
        io_saveFile(wikiLockFN(self::PAGE), $user);
    }

    private function lockOwner(): ?string
    {
        $file = wikiLockFN(self::PAGE);
        return file_exists($file) ? (string)file_get_contents($file) : null;
    }

    public function testHelpWithoutCommand(): void
    {
        $this->assertStringContainsString('USAGE', $this->runPageCommand([]));
    }

    public function testCheckout(): void
    {
        $this->runPageCommand(['checkout', self::PAGE]);

        $this->assertStringEqualsFile($this->workDir . '/page.txt', 'original');
        $this->assertSame('alice', $this->lockOwner());
        $this->assertSame([['success', self::PAGE . ' > ' . getcwd() . '/page.txt']], $this->log);
    }

    public function testCheckoutToNamedFile(): void
    {
        $this->runPageCommand(['checkout', 'DwPageTest:Page', 'copy.txt']);

        $this->assertStringEqualsFile($this->workDir . '/copy.txt', 'original');
    }

    /**
     * @return array<string, array{list<string>, string}>
     */
    public static function failures(): array
    {
        return [
            'checkout of a missing page' => [['checkout', 'dwpagetest:nope'], 'dwpagetest:nope does not yet exist'],
            'checkout to a directory' => [['checkout', self::PAGE, '.'], 'Working file . cannot be a directory'],
            'checkout to a missing directory' => [
                ['checkout', self::PAGE, 'nope/copy.txt'],
                'Directory nope does not exist',
            ],
            'commit of a missing file' => [
                ['commit', '-m', 'summary', 'nope.txt', self::PAGE],
                'nope.txt does not exist',
            ],
            'commit of a directory' => [
                ['commit', '-m', 'summary', '.', self::PAGE],
                'Working file . cannot be a directory',
            ],
        ];
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('failures')]
    public function testFailure(array $arguments, string $message): void
    {
        $this->assertFailure($message, $arguments);
        $this->assertNull($this->lockOwner());
        $this->assertSame('original', rawWiki(self::PAGE));
    }

    /**
     * @param list<string> $arguments
     */
    private function assertFailure(string $message, array $arguments): void
    {
        $actual = null;
        try {
            $this->runPageCommand($arguments);
        } catch (Exception $e) {
            $actual = $e->getMessage();
        }
        $this->assertSame($message, $actual);
    }

    public function testCheckoutIntoDataDirectory(): void
    {
        $target = dirname(wikiFN(self::PAGE)) . '/copy.txt';

        $this->assertFailure(
            'Attempt to check out file into data directory - not allowed',
            ['checkout', self::PAGE, $target]
        );
        $this->assertFileDoesNotExist($target);
    }

    public function testCommit(): void
    {
        file_put_contents('new.txt', 'changed');
        $this->runPageCommand(['commit', '--message', ' my summary ', '--trivial', 'new.txt', self::PAGE]);

        $this->assertSame('changed', rawWiki(self::PAGE));
        $this->assertNull($this->lockOwner());
        $this->assertSame([['success', 'new.txt > ' . self::PAGE]], $this->log);

        $revision = (new PageChangeLog(self::PAGE))->getCurrentRevisionInfo();
        $this->assertIsArray($revision);
        $this->assertSame('my summary', $revision['sum']);
        $this->assertSame('alice', $revision['user']);
        $this->assertSame(DOKU_CHANGE_TYPE_MINOR_EDIT, $revision['type']);
    }

    public function testCommitNeedsMessage(): void
    {
        file_put_contents('new.txt', 'changed');

        $this->assertFailure('Summary message required', ['commit', 'new.txt', self::PAGE]);
        $this->assertSame('original', rawWiki(self::PAGE));
    }

    public function testLockAndUnlock(): void
    {
        $this->runPageCommand(['lock', self::PAGE]);
        $this->assertSame('alice', $this->lockOwner());
        $this->assertSame([['success', self::PAGE . ' locked']], $this->log);

        $this->runPageCommand(['unlock', self::PAGE]);
        $this->assertNull($this->lockOwner());
        $this->assertSame([['success', self::PAGE . ' unlocked']], $this->log);
    }

    public function testLockOfAnotherUser(): void
    {
        $this->lockAs('bob');

        $locked = 'Page ' . self::PAGE . ' is already locked by another user';
        file_put_contents('new.txt', 'changed');
        $this->assertFailure($locked, ['lock', self::PAGE]);
        $this->assertFailure($locked, ['checkout', self::PAGE]);
        $this->assertFailure($locked, ['commit', '-m', 'summary', 'new.txt', self::PAGE]);
        $this->assertFailure('Page ' . self::PAGE . ' is locked by another user', ['unlock', self::PAGE]);

        $this->assertSame('bob', $this->lockOwner());
        $this->assertSame('original', rawWiki(self::PAGE));
        $this->assertFileDoesNotExist('page.txt');
    }

    public function testForceTakesLockOfAnotherUser(): void
    {
        $this->lockAs('bob');
        $this->runPageCommand(['--force', 'lock', self::PAGE]);
        $this->assertSame('alice', $this->lockOwner());

        $this->lockAs('bob');
        $this->runPageCommand(['--force', 'unlock', self::PAGE]);
        $this->assertNull($this->lockOwner());
    }

    public function testGetMeta(): void
    {
        p_set_metadata(self::PAGE, ['title' => 'My "title"', 'dwpage' => ['sub' => [1, 2]]]);

        $this->assertSame("\"My \\\"title\\\"\"\n", $this->runPageCommand(['getmeta', self::PAGE, 'title']));
        $this->assertSame([1, 2], json_decode($this->runPageCommand(['getmeta', self::PAGE, 'dwpage sub'])));
        $this->assertSame("null\n", $this->runPageCommand(['getmeta', self::PAGE, 'nope']));

        $all = json_decode($this->runPageCommand(['getmeta', self::PAGE]), true);
        $this->assertIsArray($all);
        $this->assertSame('My "title"', $all['title']);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function environments(): array
    {
        return [
            'USER' => ['carol', 'dave', 'carol'],
            'USERNAME' => ['', 'dave', 'dave'],
            'neither' => ['', '', 'admin'],
        ];
    }

    #[DataProvider('environments')]
    public function testUserFromEnvironment(string $user, string $userName, string $expected): void
    {
        $previous = ['USER' => getenv('USER'), 'USERNAME' => getenv('USERNAME')];
        putenv("USER=$user");
        putenv("USERNAME=$userName");
        try {
            global $conf;
            $this->runCommand(static fn() => new class ($conf['datadir'], false) extends PageCommand {
                use CliLogRecorder;
            }, ['lock', self::PAGE]);
        } finally {
            foreach ($previous as $name => $value) {
                putenv($value === false ? $name : "$name=$value");
            }
        }

        $this->assertSame($expected, $this->lockOwner());
    }
}
