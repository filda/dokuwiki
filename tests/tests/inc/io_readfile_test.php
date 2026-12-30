<?php

class io_readfile_test extends DokuWikiTest {

    function test_plain(){
        // since git converts line endings, we can't check in this test file but have to create it ourselves
        $plain = TMP_DIR.'/test.txt';
        file_put_contents($plain, "The\015\012Test\015\012");

        $this->assertEquals("The\012Test\012", io_readFile($plain));
        $this->assertEquals("The\015\012Test\015\012", io_readFile($plain, false));
        $this->assertEquals(false, io_readFile(__DIR__.'/io_readfile/nope.txt'));
    }

    public function testGzFiles(): void
    {
        $this->assertEquals("The\012Test\012", io_readFile(__DIR__ . '/io_readfile/test.txt.gz'));
        $this->assertEquals("The\015\012Test\015\012", io_readFile(__DIR__ . '/io_readfile/test.txt.gz', false));
        $this->assertEquals(false, io_readFile(__DIR__ . '/io_readfile/nope.txt.gz'));
        $this->assertEquals(false, io_readFile(__DIR__ . '/io_readfile/corrupt.txt.gz'));
    }

    public function testBzFiles(): void
    {
        $this->assertEquals("The\012Test\012", io_readFile(__DIR__ . '/io_readfile/test.txt.bz2'));
        $this->assertEquals("The\015\012Test\015\012", io_readFile(__DIR__ . '/io_readfile/test.txt.bz2', false));
        $this->assertEquals(false, io_readFile(__DIR__ . '/io_readfile/nope.txt.bz2'));
        $this->assertEquals(false, io_readFile(__DIR__ . '/io_readfile/corrupt.txt.bz2'));
        // internal bzfile function
        $this->assertEquals(["The\015\012", "Test\015\012"], bzfile(__DIR__ . '/io_readfile/test.txt.bz2', true));
        $this->assertEquals(
            array_fill(0, 120, str_repeat('a', 80) . "\012"),
            bzfile(__DIR__ . '/io_readfile/large.txt.bz2', true)
        );
        $line = str_repeat('a', 8888) . "\012";
        $this->assertEquals([$line, "\012", $line, "!"], bzfile(__DIR__ . '/io_readfile/long.txt.bz2', true));
    }

}
