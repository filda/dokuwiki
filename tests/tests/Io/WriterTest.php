<?php

namespace dokuwiki\test\Io;

use dokuwiki\Io\Reader;
use PHPUnit\Framework\Attributes\DataProvider;

class WriterTest extends IoTestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function provideExtensions(): array
    {
        return ['plain' => [''], 'gzip' => ['.gz'], 'bzip2' => ['.bz2']];
    }

    #[DataProvider('provideExtensions')]
    public function testSave(string $extension): void
    {
        $file = $this->dir . '/new/file.txt' . $extension;
        $writer = $this->writer(0640);

        $this->assertTrue($writer->save($file, "one\n"));
        $this->assertMode(0640, $file);
        $this->assertTrue($writer->save($file, "two\n", true));
        $this->assertSame("one\ntwo\n", Reader::read($file));
        $this->assertTrue($writer->save($file, 'new'));
        $this->assertSame('new', Reader::read($file));
        $this->assertNotLocked();
    }

    #[DataProvider('provideExtensions')]
    public function testModeOfExistingFilesIsKept(string $extension): void
    {
        if (isWindows()) {
            $this->markTestSkipped('Windows only knows read-only files');
        }
        $file = $this->dir . '/file.txt' . $extension;
        touch($file);
        chmod($file, 0600);

        $this->writer(0640)->save($file, 'content');

        $this->assertMode(0600, $file);
    }

    #[DataProvider('provideExtensions')]
    public function testSaveReportsFailure(string $extension): void
    {
        $file = $this->dir . '/directory' . $extension;
        mkdir($file);

        $this->assertFalse($this->writer()->save($file, 'content'));
        $this->assertSame(["Writing $file failed"], $this->messages);
        $this->assertNotLocked();
    }

    public function testAppendToACorruptFile(): void
    {
        file_put_contents($this->dir . '/file.bz2', 'BZh9garbage');

        $this->assertFalse($this->writer()->save($this->dir . '/file.bz2', 'more', true));
        $this->assertStringEqualsFile($this->dir . '/file.bz2', 'BZh9garbage');
    }

    /**
     * @return array<string, array{string, string, bool, int, string}>
     */
    public static function provideReplacements(): array
    {
        return [
            'replaced lines go to the end' => ["a\n", "\$1\n", false, 0, "b\nab\n\$1\n"],
            'lines are deleted' => ["a\n", '', false, 0, "b\nab\n"],
            'regex deletes the whole line' => ['/^a/', '', true, 0, "b\n"],
            'first line in its place' => ["a\n", "\$1\n", false, 1, "\$1\nb\na\nab\n"],
            'all lines in their places' => ["a\n", "c\n", false, -1, "c\nb\nc\nab\n"],
            'captures' => ['/^(a)(b?)$/', '$2$1', true, -1, "a\nb\na\nba\n"],
            'second match with a limit' => ['/^a/', 'x', true, 2, "x\nb\nx\nab\n"],
            'no match' => ["c\n", "d\n", false, 5, "a\nb\na\nab\n"],
        ];
    }

    #[DataProvider('provideReplacements')]
    public function testReplaceLines(string $old, string $new, bool $regex, int $max, string $expected): void
    {
        foreach (['', '.gz', '.bz2'] as $extension) {
            $file = $this->dir . '/file.txt' . $extension;
            $this->writer()->write($file, "a\nb\na\nab\n");

            $this->assertTrue($this->writer()->replaceLines($file, $old, $new, $regex, $max));
            $this->assertSame($expected, Reader::read($file), $extension);
        }
        $this->assertNotLocked();
    }

    public function testReplaceLinesDeletesAnEmptyFile(): void
    {
        file_put_contents($this->dir . '/file', "a\n");

        $this->assertTrue($this->writer()->replaceLines($this->dir . '/file', "a\n", ''));
        $this->assertFileDoesNotExist($this->dir . '/file');
        $this->assertNotLocked();
    }

    public function testReplaceLinesNeedsALine(): void
    {
        file_put_contents($this->dir . '/file', "a\n");

        $this->expectLogMessage('io_replaceInFile() $oldline parameter cannot be empty');

        $this->assertFalse($this->writer()->replaceLines($this->dir . '/file', '', 'b'));
        $this->assertStringEqualsFile($this->dir . '/file', "a\n");
    }

    public function testReplaceLinesKeepsACorruptFile(): void
    {
        file_put_contents($this->dir . '/file.bz2', 'BZh9garbage');

        $this->assertFalse($this->writer()->replaceLines($this->dir . '/file.bz2', 'a', 'b'));
        $this->assertStringEqualsFile($this->dir . '/file.bz2', 'BZh9garbage');
        $this->assertNotLocked();
    }

    public function testReplaceLinesReportsFailure(): void
    {
        if (isWindows() || posix_geteuid() === 0) {
            $this->markTestSkipped('needs a file that cannot be written');
        }
        file_put_contents($this->dir . '/file', "a\nb\n");
        chmod($this->dir . '/file', 0400);

        $this->assertFalse($this->writer()->replaceLines($this->dir . '/file', "a\n", ''));
        $this->assertSame(["Removing content from {$this->dir}/file failed"], $this->messages);
        $this->assertNotLocked();
    }

    public function testRename(): void
    {
        file_put_contents($this->dir . '/from', 'new');
        file_put_contents($this->dir . '/to', 'old');

        $this->assertTrue($this->writer()->rename($this->dir . '/from', $this->dir . '/to'));
        $this->assertStringEqualsFile($this->dir . '/to', 'new');
        $this->assertFileDoesNotExist($this->dir . '/from');
        $this->assertFalse($this->writer()->rename($this->dir . '/from', $this->dir . '/to'));
    }
}
