<?php

namespace dokuwiki\test\File;

use dokuwiki\File\LocaleFile;
use DokuWikiTest;

class LocaleFileTest extends DokuWikiTest
{
    public function testGetPath(): void
    {
        $local = TMP_DIR . '/locale-local/';
        $core = TMP_DIR . '/locale-core/';
        io_saveFile($local . 'cs/edit.txt', 'x');
        io_saveFile($core . 'cs/edit.txt', 'x');
        io_saveFile($core . 'cs/login.txt', 'x');
        $locale = new LocaleFile($local, $core, 'cs');

        $this->assertSame($local . 'cs/edit.txt', $locale->getPath('edit'));
        $this->assertSame($core . 'cs/login.txt', $locale->getPath('login'));
        $this->assertSame($core . 'en/login.html', $locale->getPath('login', 'html'));

        io_rmdir($local, true);
        io_rmdir($core, true);
    }
}
