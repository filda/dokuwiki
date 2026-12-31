<?php

namespace dokuwiki\test\Cli;

use dokuwiki\Cli\GitToolCommand;
use dokuwiki\plugin\extension\Repository;
use dokuwiki\test\mock\CliLogRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

/**
 * The bundled php-cli still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class GitToolCommandTest extends CommandTestCase
{
    private const HTTPS = 'https://github.com/user/repo.git';
    private const SSH = 'git@github.com:user/repo.git';

    /** @var string[] */
    protected $pluginsEnabled = ['extension'];

    private string $root;

    private string $previousDir;

    /** @var list<array{string, string}> directory and command */
    private array $executed = [];

    /** @var list<string> the commands containing one of these fail */
    private array $failing = [];

    /** @var list<string> */
    private array $downloaded = [];

    /** @var list<array{string, string}> */
    private array $log = [];

    public function setUp(): void
    {
        parent::setUp();
        $this->previousDir = (string)getcwd();
        $this->root = self::getTmpDir() . '/gittoolcommand/';
        foreach (['.git', 'lib/plugins/one/.git', 'lib/plugins/two', 'lib/tpl/three/.git'] as $dir) {
            mkdir($this->root . $dir, 0700, true);
        }
    }

    protected function tearDown(): void
    {
        chdir($this->previousDir);
        \TestUtils::rdelete($this->root);
        parent::tearDown();
    }

    /**
     * @param list<string> $arguments
     */
    private function runGitTool(array $arguments): string
    {
        $shell = function (string $command): int {
            $directory = $this->realPath((string)getcwd());
            $this->executed[] = [$directory, $command];
            foreach ($this->failing as $part) {
                if (str_contains($command, $part) || str_contains($directory, $part)) {
                    return 128;
                }
            }
            return 0;
        };
        $download = function (string $extension): void {
            if (in_array($extension, $this->failing, true)) {
                throw new \Exception('no download');
            }
            $this->downloaded[] = $extension;
        };

        $command = null;
        $output = $this->runCommand(function () use ($shell, $download, &$command) {
            $command = new class (
                $this->root,
                $this->root . 'lib/plugins/',
                $this->root . 'lib/tpl/',
                false
            ) extends GitToolCommand {
                use CliLogRecorder;

                public \Closure $shell;
                public \Closure $download;

                /** @inheritdoc */
                protected function runShell(string $command): int
                {
                    return ($this->shell)($command);
                }

                /** @inheritdoc */
                protected function download(string $ext): void
                {
                    ($this->download)($ext);
                }
            };
            $command->shell = $shell;
            $command->download = $download;
            return $command;
        }, $arguments);
        $this->assertNotNull($command);
        $this->log = $command->log;
        return $output;
    }

    /**
     * Let the extension repository know the extension
     */
    private function register(string $extension, string $sourceRepo): void
    {
        self::callInaccessibleMethod(Repository::getInstance(), 'storeCache', [$extension, [
            'plugin' => $extension,
            'sourcerepo' => $sourceRepo,
        ]]);
    }

    /**
     * @return list<string>
     */
    private function commands(): array
    {
        return array_column($this->executed, 1);
    }

    private function cloneCommand(string $url, string $target): string
    {
        return 'git clone ' . escapeshellarg($url) . ' ' . escapeshellarg($this->root . "lib/$target");
    }

    /**
     * Windows can have short names in the path of the temporary directory
     */
    private function realPath(string $path): string
    {
        return \TestUtils::w2u((string)realpath($path));
    }

    #[DataProvider('repoCommands')]
    public function testListsRepositories(string $command): void
    {
        $output = $this->runGitTool([$command]);

        $this->assertSame(
            [rtrim($this->root, '/'), $this->root . 'lib/plugins/one', $this->root . 'lib/tpl/three'],
            explode("\n", trim($output))
        );
        $this->assertSame([
            ['info', 'Looking for .git directories'],
            ['success', 'Found 3 .git directories'],
        ], $this->log);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function repoCommands(): array
    {
        return ['repos' => ['repos'], 'repo' => ['repo']];
    }

    public function testNoRepositories(): void
    {
        foreach (['.git', 'lib/plugins/one/.git', 'lib/tpl/three/.git'] as $dir) {
            rmdir($this->root . $dir);
        }

        $this->assertSame('', $this->runGitTool(['repos']));
        $this->assertContains(['error', 'Found no .git directories'], $this->log);
    }

    public function testRunsGitInEveryRepository(): void
    {
        $this->failing = ['plugins/one'];
        $this->runGitTool(['log', 'two words', "it's"]);

        $command = implode(' ', array_map(escapeshellarg(...), ['git', 'log', 'two words', "it's"]));
        $root = rtrim($this->root, '/');
        $this->assertSame([
            [$this->realPath($root), $command],
            [$this->realPath($root . '/lib/plugins/one'), $command],
            [$this->realPath($root . '/lib/tpl/three'), $command],
        ], $this->executed);
        $this->assertContains(['success', "git succeeded in $root"], $this->log);
        $this->assertContains(['error', "git failed in $root/lib/plugins/one"], $this->log);
        $this->assertContains(['success', "git succeeded in $root/lib/tpl/three"], $this->log);
    }

    public function testCloneUsesSshFirst(): void
    {
        $this->register('new', 'https://github.com/user/repo');
        $this->register('template:new', 'https://github.com/user/repo');
        $this->runGitTool(['clone', 'new', 'template:new']);

        $this->assertSame([
            $this->cloneCommand(self::SSH, 'plugins/new'),
            $this->cloneCommand(self::SSH, 'tpl/new'),
        ], $this->commands());
        $this->assertContains(
            ['success', 'successfully cloned the following extensions: new, template:new'],
            $this->log
        );
    }

    public function testCloneFallsBackToHttps(): void
    {
        $this->register('new', 'https://github.com/user/repo');
        $this->failing = ['git@'];
        $this->runGitTool(['clone', 'new']);

        $this->assertSame([
            $this->cloneCommand(self::SSH, 'plugins/new'),
            $this->cloneCommand(self::HTTPS, 'plugins/new'),
        ], $this->commands());
        $this->assertContains(['success', 'cloning of new succeeded'], $this->log);
    }

    #[DataProvider('cloningCommands')]
    public function testPreferHttps(string $command): void
    {
        $this->register('new', 'https://github.com/user/repo');
        $this->runGitTool([$command, '--prefer-https', 'new']);

        $this->assertSame([$this->cloneCommand(self::HTTPS, 'plugins/new')], $this->commands());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function cloningCommands(): array
    {
        return ['clone' => ['clone'], 'install' => ['install']];
    }

    public function testCloneErrors(): void
    {
        $this->register('norepo', '');
        $this->register('broken', 'https://github.com/user/repo');
        $this->failing = ['git clone'];
        $this->runGitTool(['clone', 'norepo', 'broken']);

        $this->assertContains(['error', 'could not find a repository for norepo'], $this->log);
        $this->assertContains(['error', 'cloning of broken failed'], $this->log);
        $this->assertContains(['error', 'failed to clone the following extensions: norepo, broken'], $this->log);
        $this->assertNotContains('success', array_column($this->log, 0));
    }

    public function testInstallDownloadsWithoutRepository(): void
    {
        $this->register('norepo', '');
        $this->register('nodownload', '');
        $this->register('new', 'https://github.com/user/repo');
        $this->register('broken', 'https://github.com/user/broken');
        $this->failing = ['nodownload', 'user/broken'];
        $this->runGitTool(['install', 'norepo', 'nodownload', 'new', 'broken']);

        $this->assertSame(['norepo'], $this->downloaded);
        $this->assertContains(['error', 'failed to install nodownload via download'], $this->log);
        $this->assertContains(['success', 'successfully installed the following extensions: norepo, new'], $this->log);
        $this->assertContains(['error', 'failed to install the following extensions: nodownload, broken'], $this->log);
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function sourceRepos(): array
    {
        return [
            'github page' => ['https://github.com/user/repo/tree/main', self::HTTPS],
            'gitorious' => ['https://gitorious.org/user/repo', 'https://git.gitorious.org/user/repo.git'],
            'gitorious project' => ['https://gitorious.org/user/', 'https://git.gitorious.org/user/user.git'],
            'bitbucket' => ['https://bitbucket.org/user/repo', 'https://bitbucket.org/user/repo.git'],
            'other host' => ['https://example.com/user/repo', null],
        ];
    }

    #[DataProvider('sourceRepos')]
    public function testSourceRepository(string $url, ?string $expected): void
    {
        $this->register('new', $url);
        $this->runGitTool(['clone', '--prefer-https', 'new']);

        $this->assertSame(
            $expected === null ? [] : [$this->cloneCommand($expected, 'plugins/new')],
            $this->commands()
        );
    }

    public function testSshForBitbucket(): void
    {
        $this->register('new', 'https://bitbucket.org/user/repo');
        $this->runGitTool(['clone', 'new']);

        $this->assertSame([$this->cloneCommand('git@bitbucket.org:user/repo.git', 'plugins/new')], $this->commands());
    }
}
