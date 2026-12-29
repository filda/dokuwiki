<?php

namespace dokuwiki\test\Io;

use dokuwiki\Io\Lock;

class LockTest extends IoTestCase
{
    private function lockPath(string $file): string
    {
        return $this->lockDir . '/' . hash('sha256', $file);
    }

    public function testAcquireAndRelease(): void
    {
        $lock = new Lock($this->lockDir, 0750);

        $lock->acquire('/some/file');
        $this->assertDirectoryExists($this->lockPath('/some/file'));
        $this->assertMode(0750, $this->lockPath('/some/file'));

        $lock->release('/some/file');
        $this->assertNotLocked();
    }

    public function testStaleLockIsIgnoredAfterTheTimeout(): void
    {
        mkdir($this->lockPath('file'));
        $start = microtime(true);

        (new Lock($this->lockDir, 0, 0))->acquire('file');

        $this->assertLessThan(3, microtime(true) - $start);
        $this->assertDirectoryExists($this->lockPath('file'));
    }

    public function testReleaseWithoutLock(): void
    {
        (new Lock($this->lockDir))->release('file');

        $this->assertNotLocked();
    }
}
