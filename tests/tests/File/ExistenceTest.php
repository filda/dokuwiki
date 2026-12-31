<?php

namespace dokuwiki\test\File;

use dokuwiki\File\Existence;
use DokuWikiTest;

class ExistenceTest extends DokuWikiTest
{
    public function testPage(): void
    {
        io_saveFile(wikiFN('existence:page'), 'x');

        $this->assertTrue(Existence::page('existence:page#section'));
        $this->assertTrue(Existence::page('Existence:Page'));
        if (!isWindows()) { // file names are case-insensitive there
            $this->assertFalse(Existence::page('Existence:Page', '', false));
        }
        $this->assertFalse(Existence::page('existence:page', 123));
        $this->assertFalse(Existence::page('existence:none', 123, true, true));
    }

    public function testMedia(): void
    {
        $this->assertTrue(Existence::media('wiki:dokuwiki-128.png'));
        $this->assertFalse(Existence::media('wiki:dokuwiki-128.png', 123));
        $this->assertFalse(Existence::media('wiki:none.png', 123, true, true));
    }
}
