<?php

namespace dokuwiki\test\Js;

use dokuwiki\Js\JQuery;
use DokuWikiTest;

class JQueryTest extends DokuWikiTest
{
    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        $conf['gzip_output'] = 0;
    }

    protected function tearDown(): void
    {
        global $conf;
        \TestUtils::rdelete($conf['cachedir']);
        mkdir($conf['cachedir'], 0700);
        parent::tearDown();
    }

    public function testContainsBothLibraries(): void
    {
        global $conf;
        ob_start();
        (new JQuery())->out();
        $js = (string)ob_get_clean();

        $directory = DOKU_INC . 'lib/scripts/jquery';
        $this->assertStringContainsString((string)file_get_contents("$directory/jquery.min.js"), $js);
        $this->assertStringContainsString((string)file_get_contents("$directory/jquery-ui.min.js"), $js);
        $this->assertStringNotContainsString('sourceMappingURL', $js);

        $files = glob($conf['cachedir'] . '/*/*.js') ?: [];
        $this->assertCount(1, $files);
        $this->assertStringEqualsFile($files[0], $js);
    }
}
