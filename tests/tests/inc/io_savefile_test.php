<?php

class io_savefile_test extends DokuWikiTest {

    function _write($file){
        $contents = "The\012Write\012Test\012";
        $this->assertTrue(io_saveFile($file, $contents));
        $this->assertEquals($contents, io_readFile($file));
        $this->assertTrue(io_saveFile($file, $contents, true));
        $this->assertEquals($contents.$contents, io_readFile($file));
    }

    function test_write(){
        $this->_write(TMP_DIR.'/test.txt');
    }

    public function testGzWrite(): void
    {
        $this->_write(TMP_DIR . '/test.txt.gz');
    }

    public function testBzWrite(): void
    {
        $this->_write(TMP_DIR . '/test.txt.bz2');
    }

}
