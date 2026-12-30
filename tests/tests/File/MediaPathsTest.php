<?php

namespace dokuwiki\test\File;

use dokuwiki\File\FileNameEncoder;
use dokuwiki\File\MediaPaths;
use DokuWikiTest;

class MediaPathsTest extends DokuWikiTest
{
    public function testPaths(): void
    {
        $paths = new MediaPaths(new FileNameEncoder('url'), '/media', '/old', '/meta');

        $this->assertSame('/media/a/%C5%BE.png', $paths->getMedia('a:ž.png'));
        $this->assertSame('/old/a/b.123.png', $paths->getMedia('a:b.png', 123));
        $this->assertSame('/old/a/b.0.png', $paths->getMedia('a:b.png', 0));
        $this->assertSame('/meta/a/b.png.changes', $paths->getMeta('a:b.png', '.changes'));
    }
}
