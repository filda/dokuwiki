<?php

namespace dokuwiki\test\Info;

use dokuwiki\Info\Version;
use DokuWikiTest;

class VersionTest extends DokuWikiTest
{
    private const SHA = '0123456789abcdef0123456789abcdef01234567';

    private string $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = self::getTmpDir() . '/version/';
        io_mkdir_p($this->dir);
    }

    protected function tearDown(): void
    {
        \TestUtils::rdelete($this->dir);
        parent::tearDown();
    }

    private function write(string $file, string $content): void
    {
        io_mkdir_p(dirname($this->dir . $file));
        file_put_contents($this->dir . $file, $content);
    }

    private function versionWithGitLog(string $log): Version
    {
        return new class ($this->dir, $log) extends Version {
            public function __construct(string $directory, private readonly string $log)
            {
                parent::__construct($directory, '58');
            }

            protected function gitLog(): string
            {
                return $this->log;
            }
        };
    }

    private function writeCommit(int $timestamp): void
    {
        $commit = "commit 99\0tree 1\nparent 2\nauthor A <a@example.com> 1 +0000\n" .
            "committer C <c@example.com> $timestamp +0000\n\nMessage\n";
        $this->write('.git/objects/01/' . substr(self::SHA, 2), (string)gzcompress($commit));
    }

    public function testRelease(): void
    {
        $this->write('VERSION', "2025-05-14b \"Librarian\"\n");
        io_mkdir_p($this->dir . '.git');
        $version = new Version($this->dir, '58');

        $this->assertSame(['date' => '2025-05-14b "Librarian"', 'type' => 'Release'], $version->getData());
        $this->assertSame('Release 2025-05-14b "Librarian"', $version->getString());
    }

    public function testSnapshot(): void
    {
        $this->assertSame('snapshot? update version 58', (new Version($this->dir, '58'))->getString());
    }

    public function testGitCommand(): void
    {
        io_mkdir_p($this->dir . '.git');
        $version = $this->versionWithGitLog("0123456 (Fix (the, bug), 2026-12-29)\n");

        $this->assertSame('Git 2026-12-29 (0123456)', $version->getString());
    }

    public function testDetachedHead(): void
    {
        $this->write('.git/HEAD', self::SHA . "\n");
        $this->writeCommit(1_700_000_000);

        $this->assertSame(
            ['type' => 'Git', 'date' => date('Y-m-d', 1_700_000_000), 'sha' => self::SHA],
            $this->versionWithGitLog('')->getData()
        );
    }

    public function testBranch(): void
    {
        $this->write('.git/HEAD', "ref: refs/heads/main\n");
        $this->write('.git/refs/heads/main', self::SHA . "\n");

        $this->assertSame('Git unknown (' . self::SHA . ')', $this->versionWithGitLog('')->getString());
    }

    public function testPackedBranch(): void
    {
        $this->write('.git/HEAD', "ref: refs/heads/main\n");
        $this->write('.git/packed-refs', "# pack-refs\nffff refs/heads/a\n" . self::SHA . " refs/heads/main\n");

        $this->assertSame('Git unknown (' . self::SHA . ')', $this->versionWithGitLog('')->getString());
    }

    public function testUnknownBranch(): void
    {
        $this->write('.git/HEAD', "ref: refs/heads/main\n");
        $this->assertSame('Git unknown', $this->versionWithGitLog('')->getString());

        $this->write('.git/packed-refs', self::SHA . " refs/heads/other\n");
        $this->assertSame('Git unknown', $this->versionWithGitLog('')->getString());
    }

    public function testEmptyRepository(): void
    {
        io_mkdir_p($this->dir . '.git');

        $this->assertSame(['type' => 'Git', 'date' => 'unknown'], $this->versionWithGitLog('')->getData());
    }

    public function testCommitWithoutDate(): void
    {
        $this->write('.git/HEAD', self::SHA);
        $this->write('.git/objects/01/' . substr(self::SHA, 2), (string)gzcompress("commit 5\0tree"));

        $this->assertSame('Git unknown (' . self::SHA . ')', $this->versionWithGitLog('')->getString());
    }
}
