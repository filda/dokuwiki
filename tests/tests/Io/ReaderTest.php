<?php

namespace dokuwiki\test\Io;

use dokuwiki\Io\Reader;
use PHPUnit\Framework\Attributes\DataProvider;

class ReaderTest extends IoTestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function provideExtensions(): array
    {
        return ['plain' => [''], 'gzip' => ['.gz'], 'bzip2' => ['.bz2']];
    }

    #[DataProvider('provideExtensions')]
    public function testRead(string $extension): void
    {
        $file = $this->dir . '/file.txt' . $extension;
        $content = str_repeat("line\r\n", 5000);
        $this->writer()->write($file, $content);

        $this->assertSame($content, Reader::read($file, false));
        $this->assertSame(str_repeat("line\n", 5000), Reader::read($file));
        $this->assertSame(strlen($content), Reader::getSize($file));
    }

    #[DataProvider('provideExtensions')]
    public function testReadLines(string $extension): void
    {
        $file = $this->dir . '/file.txt' . $extension;
        $this->writer()->write($file, "one\n\ntwo\r\nthree");

        $this->assertSame(["one\n", "\n", "two\r\n", 'three'], Reader::readLines($file));
    }

    #[DataProvider('provideExtensions')]
    public function testEmptyFile(string $extension): void
    {
        $file = $this->dir . '/file.txt' . $extension;
        $this->writer()->write($file, '');

        $this->assertSame('', Reader::read($file));
        $this->assertSame([], Reader::readLines($file));
        $this->assertSame(0, Reader::getSize($file));
    }

    #[DataProvider('provideExtensions')]
    public function testMissingFile(string $extension): void
    {
        $file = $this->dir . '/missing.txt' . $extension;

        $this->assertSame('', Reader::read($file));
        $this->assertSame(0, Reader::getSize($file));
    }

    public function testSeveralGzipStreams(): void
    {
        $file = $this->dir . '/file.gz';
        $parts = [str_repeat('a', 100), random_bytes(20_000), '', str_repeat('b', 50_000)];
        file_put_contents($file, implode('', array_map(gzencode(...), $parts)));

        $this->assertSame(implode('', $parts), Reader::readGzip($file));
    }

    public function testCorruptFiles(): void
    {
        file_put_contents($this->dir . '/file.gz', 'no archive');
        file_put_contents($this->dir . '/file.bz2', 'BZh9garbage');

        $this->assertFalse(Reader::read($this->dir . '/file.gz'));
        $this->assertFalse(Reader::read($this->dir . '/file.bz2'));
        $this->assertFalse(Reader::readLines($this->dir . '/file.bz2'));
        $this->assertSame(0, Reader::getSize($this->dir . '/file.bz2'));
    }

    public function testMissingGzipFile(): void
    {
        $this->assertFalse(Reader::readGzip($this->dir . '/missing.gz'));
    }

    public function testSizeOfATruncatedGzipFile(): void
    {
        file_put_contents($this->dir . '/file.gz', 'ab');

        $this->assertSame(0, Reader::getSize($this->dir . '/file.gz'));
    }

    public function testGrep(): void
    {
        file_put_contents($this->dir . '/file', "a1\nb1\na2\n" . str_repeat('x', 10_000) . "\n");

        $this->assertSame(["a1\n", "a2\n"], Reader::grep($this->dir . '/file', '/^a/'));
        $this->assertSame(["a1\n"], Reader::grep($this->dir . '/file', '/^a/', 1));
        $this->assertSame([['a1', '1'], ['a2', '2']], Reader::grep($this->dir . '/file', '/^a(\d)/', 0, true));
        $this->assertCount(1, (array)Reader::grep($this->dir . '/file', '/^x+$/'));
        $this->assertFalse(Reader::grep($this->dir . '/missing', '/a/'));
    }
}
