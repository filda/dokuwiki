<?php

namespace dokuwiki\test\File;

use dokuwiki\File\PathId;
use DokuWikiTest;

class PathIdTest extends DokuWikiTest
{
    public function testFromPath(): void
    {
        $this->assertSame('wiki:syntax', PathId::fromPath('/wiki/syntax.txt'));
        $this->assertSame('wiki:syntax.txt', PathId::fromPath('/wiki/syntax.txt', true));
        $this->assertSame('wiki:a.txt.png', PathId::fromPath('wiki/a.txt.png'));
        $this->assertSame('wiki:ž', PathId::fromPath('/wiki/' . utf8_encodeFN('ž') . '.txt'));
        $this->assertSame('', PathId::fromPath('/'));
    }
}
