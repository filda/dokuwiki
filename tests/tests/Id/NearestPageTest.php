<?php

namespace dokuwiki\test\Id;

use dokuwiki\Id\NearestPage;
use DokuWikiTest;

class NearestPageTest extends DokuWikiTest
{
    public function testFind(): void
    {
        foreach (['nearest', 'a:nearest', 'a:b:nearest'] as $id) {
            io_saveFile(wikiFN($id), 'x');
        }
        $permission = static fn(string $id): int => $id === 'a:b:nearest' ? AUTH_NONE : AUTH_READ;

        $this->assertSame('a:b:nearest', (new NearestPage('a:b:c:page'))->find('nearest'));
        $this->assertSame('a:nearest', (new NearestPage('a:b:c:page', $permission))->find('nearest'));
        $this->assertSame('nearest', (new NearestPage('other:page', $permission))->find('nearest'));
        $this->assertFalse((new NearestPage('a:page'))->find('unknown'));
        $this->assertFalse((new NearestPage('a:page'))->find(''));
    }
}
