<?php

namespace dokuwiki\test\Id;

use dokuwiki\Id\HiddenPages;
use DokuWikiTest;

class HiddenPagesTest extends DokuWikiTest
{
    public function testIsHidden(): void
    {
        $pages = new HiddenPages('^:secret|draft$');

        $this->assertTrue($pages->isHidden('secret:page'));
        $this->assertTrue($pages->isHidden('wiki:Draft'));
        $this->assertFalse($pages->isHidden('wiki:secret'));
        $this->assertFalse((new HiddenPages(''))->isHidden('secret:page'));
    }

    public function testAlreadyHidden(): void
    {
        $data = ['id' => 'wiki:page', 'hidden' => true];
        (new HiddenPages(''))->check($data);

        $this->assertTrue($data['hidden']);
    }

    public function testNothingIsHiddenInTheAdminPages(): void
    {
        global $ACT, $conf;
        $conf['hidepages'] = 'secret';
        $ACT = 'show';
        $this->assertTrue(HiddenPages::fromConfig()->isHidden('secret'));

        $ACT = 'admin';
        $this->assertFalse(HiddenPages::fromConfig()->isHidden('secret'));
    }
}
