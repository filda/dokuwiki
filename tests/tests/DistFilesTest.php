<?php

namespace dokuwiki\test;

use dokuwiki\DistFiles;

class DistFilesTest extends \DokuWikiTest
{
    protected string $root;

    public function setUp(): void
    {
        parent::setUp();
        $this->root = self::getTmpDir() . '/distfiles/';
        io_rmdir($this->root, true);
        foreach (
            [
                'doku.php' => 'doku',
                'inc/.htaccess' => 'deny',
                'lib/plugins/foo/plugin.info.txt' => 'base foo',
                'data/pages/start.txt' => 'page',
                'conf/local.php' => 'conf',
                '.git/HEAD' => 'ref',
                'lib/data/x.txt' => 'nested data dir is listed',
            ] as $path => $content
        ) {
            io_saveFile($this->root . $path, $content);
        }
    }

    public function tearDown(): void
    {
        io_rmdir($this->root, true);
        parent::tearDown();
    }

    public function testCreateListsFilesSortedWithVersionComment(): void
    {
        $expected = "# dev2026-12-20 a1b2c3d\n"
            . hash('sha256', 'doku') . "  doku.php\n"
            . hash('sha256', 'deny') . "  inc/.htaccess\n"
            . hash('sha256', 'nested data dir is listed') . "  lib/data/x.txt\n"
            . hash('sha256', 'base foo') . "  lib/plugins/foo/plugin.info.txt\n";

        $this->assertSame($expected, DistFiles::create($this->root, "dev2026-12-20 a1b2c3d\n"));
    }

    public function testCreateKeepsTheVersionOnOneLine(): void
    {
        $list = DistFiles::create($this->root, "2026-07-14d\n\"Mort\"");

        $this->assertStringStartsWith("# 2026-07-14d \"Mort\"\n", $list);
    }

    public function testWriteStoresTheListWithTheVersionOfTheInstallation(): void
    {
        io_saveFile($this->root . 'VERSION', "2026-07-14d \"Mort\"\n");

        $this->assertTrue(DistFiles::write($this->root));

        $list = (string)file_get_contents($this->root . DistFiles::FILE);
        $this->assertStringStartsWith("# 2026-07-14d \"Mort\"\n", $list);
        $this->assertStringContainsString(hash('sha256', 'doku') . "  doku.php\n", $list);
        $this->assertStringNotContainsString('  data/', $list);
        $this->assertStringNotContainsString('  conf/', $list);
    }
}
