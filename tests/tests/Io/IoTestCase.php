<?php

namespace dokuwiki\test\Io;

use dokuwiki\Io\Directories;
use dokuwiki\Io\Lock;
use dokuwiki\Io\Writer;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * An empty directory for the files of a test and one for the locks
 */
abstract class IoTestCase extends DokuWikiTest
{
    use MessageCollector;

    protected string $dir;

    protected string $lockDir;

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
        $this->dir = self::getTmpDir() . '/io';
        $this->lockDir = self::getTmpDir() . '/io-locks';
        mkdir($this->dir);
        mkdir($this->lockDir);
    }

    protected function tearDown(): void
    {
        \TestUtils::rdelete($this->dir);
        \TestUtils::rdelete($this->lockDir);
        parent::tearDown();
    }

    protected function writer(int $mode = 0): Writer
    {
        return new Writer(new Directories(), new Lock($this->lockDir), $mode);
    }

    protected function assertNotLocked(): void
    {
        $this->assertSame(['.', '..'], scandir($this->lockDir));
    }

    protected function assertMode(int $mode, string $path): void
    {
        clearstatcache();
        if (!isWindows()) {
            $this->assertSame($mode, fileperms($path) & 0777);
        }
    }
}
