<?php

namespace dokuwiki\test\Io;

use dokuwiki\Io\Directories;

class DirectoriesTest extends IoTestCase
{
    public function testCreateSetsTheModeOfEachNewDirectory(): void
    {
        $this->assertTrue((new Directories(0750))->create($this->dir . '/a/b'));

        $this->assertMode(0750, $this->dir . '/a');
        $this->assertMode(0750, $this->dir . '/a/b');
    }

    public function testCreateFailsBelowAFile(): void
    {
        touch($this->dir . '/file');
        $directories = new Directories();

        $this->assertFalse($directories->create($this->dir . '/file'));
        $this->assertFalse($directories->create($this->dir . '/file/a/b'));
    }

    public function testCreateForReportsFailure(): void
    {
        touch($this->dir . '/file');

        (new Directories())->createFor($this->dir . '/file/name.txt');

        $this->assertSame(["Creating directory {$this->dir}/file failed"], $this->messages);
    }

    public function testDeleteKeepsDirectoriesWithFiles(): void
    {
        $directories = new Directories();
        $directories->create($this->dir . '/a/b');
        $directories->create($this->dir . '/a/c');
        touch($this->dir . '/a/c/file');

        $this->assertFalse($directories->delete($this->dir . '/a'));
        $this->assertFileExists($this->dir . '/a/c/file');

        $this->assertTrue($directories->delete($this->dir . '/a', true));
        $this->assertDirectoryDoesNotExist($this->dir . '/a');
    }

    public function testDeleteWithoutPath(): void
    {
        $this->assertFalse((new Directories())->delete('', true));
        $this->assertTrue((new Directories())->delete($this->dir . '/missing'));
    }

    public function testCreateTemporary(): void
    {
        $directories = new Directories();
        $first = (string)$directories->createTemporary($this->dir);

        $this->assertDirectoryExists($first);
        $this->assertSame($this->dir, dirname($first));
        $this->assertNotSame($first, $directories->createTemporary($this->dir));

        touch($this->dir . '/file');
        $this->assertFalse($directories->createTemporary($this->dir . '/file'));
    }
}
