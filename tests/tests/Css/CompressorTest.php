<?php

namespace dokuwiki\test\Css;

use dokuwiki\Css\Compressor;
use DokuWikiTest;

/**
 * More cases are in css_css_compress_test
 */
class CompressorTest extends DokuWikiTest
{
    public function testUrlOverSeveralLines(): void
    {
        $this->assertSame('a{b:url(//host/image.png)}', (new Compressor())->compress("a{b:url(//host/\nimage.png)}"));
    }
}
