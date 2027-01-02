<?php

namespace dokuwiki\test\JpegMeta;

use dokuwiki\Logger;
use JpegMeta;
use PHPUnit\Framework\TestCase;

/**
 * Reads and saves JPEG files built by the test
 */
abstract class JpegMetaTestCase extends TestCase
{
    protected string $dir;
    protected string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/' . uniqid('jpegmeta', true);
        $this->file = $this->dir . '/image.jpg';
        io_mkdir_p($this->dir);
    }

    protected function tearDown(): void
    {
        io_rmdir($this->dir, true);
        parent::tearDown();
    }

    protected function meta(string $jpeg): JpegMeta
    {
        file_put_contents($this->file, $jpeg);
        clearstatcache();
        return new JpegMeta($this->file);
    }

    protected function save(JpegMeta $meta, string $file = ''): bool
    {
        return $this->withoutNotices(static fn() => $meta->save($file));
    }

    /**
     * JpegMeta raises notices when it writes IPTC data and when the file is not a JPEG
     *
     * @template T
     * @param callable(): T $call
     * @return T
     */
    protected function withoutNotices(callable $call): mixed
    {
        set_error_handler(static fn() => true, E_NOTICE | E_WARNING);
        try {
            return $call();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @param callable(): void $call
     */
    protected function assertLogs(string $message, callable $call): void
    {
        $file = Logger::getInstance()->getLogfile();
        $before = is_file($file) ? (int)filesize($file) : 0;
        Logger::getInstance()->expect($message);
        $call();
        $this->assertFileExists($file);
        $this->assertStringContainsString($message, (string)file_get_contents($file, offset: $before));
        clearstatcache();
    }

    protected function assertSavedAs(string $expected, JpegMeta $meta): void
    {
        $this->assertTrue($this->save($meta));
        $this->assertSame(bin2hex($expected), bin2hex((string)file_get_contents($this->file)));
    }
}
