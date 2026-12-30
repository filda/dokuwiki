<?php

namespace dokuwiki\test\File;

use dokuwiki\File\FileNameEncoder;
use dokuwiki\File\PagePaths;
use DokuWikiTest;

class PagePathsTest extends DokuWikiTest
{
    private string $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = TMP_DIR . '/pagepaths';
        io_mkdir_p($this->dir);
    }

    protected function tearDown(): void
    {
        io_rmdir($this->dir, true);
        parent::tearDown();
    }

    private function paths(string $compression = ''): PagePaths
    {
        return new PagePaths(new FileNameEncoder('url'), '/pages', $this->dir, $this->dir, '/locks', $compression);
    }

    public function testCurrentPage(): void
    {
        $this->assertSame('/pages/a/b.txt', $this->paths('gz')->getPage('a:b'));
        $this->assertSame('/pages/a/%C5%BE.txt', $this->paths()->getPage('a:ž'));
    }

    public function testOldRevision(): void
    {
        $file = $this->dir . '/a.123.txt';

        $this->assertSame($file, $this->paths()->getPage('a', 123));
        $this->assertSame($file . '.bz2', $this->paths('bz2')->getPage('a', 123));
        touch($file . '.bz2');
        $this->assertSame($file . '.bz2', $this->paths('gz')->getPage('a', 123));
        touch($file . '.gz');
        $this->assertSame($file . '.gz', $this->paths('bz2')->getPage('a', 123));
    }

    public function testLock(): void
    {
        $this->assertMatchesRegularExpression('#^/locks/[0-9a-f]{32}\.lock$#', $this->paths()->getLock('a:b'));
    }

    public function testMetaFiles(): void
    {
        foreach (['a.meta', 'a.changes', 'a.b.meta', 'ab.meta'] as $file) {
            touch("$this->dir/$file");
        }

        $this->assertSame("$this->dir/x/y.meta", $this->paths()->getMeta('x:y', '.meta'));
        $this->assertSame(
            ["$this->dir/a.changes", "$this->dir/a.meta"],
            array_values($this->paths()->getMetaFiles('a'))
        );
        $this->assertSame([], $this->paths()->getMetaFiles('none'));
    }
}
