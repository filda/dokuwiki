<?php

namespace dokuwiki\test\Js;

use dokuwiki\Extension\Event;
use dokuwiki\Js\JQueryUrls;
use DokuWikiTest;

class JQueryUrlsTest extends DokuWikiTest
{
    private string $file;

    public function setUp(): void
    {
        parent::setUp();
        $this->file = TMP_DIR . '/jquery-versions';
        file_put_contents($this->file, "# comment\n\nJQ_VERSION=1.2.3\n UI = 4.5 # comment\nBROKEN\n");
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        parent::tearDown();
    }

    public function testLocalUrl(): void
    {
        $this->assertSame(
            ['/wiki/lib/exe/jquery.php?tseed=' . hash('sha256', '1.2.3-4.5-')],
            (new JQueryUrls($this->file, '/wiki/'))->getUrls()
        );
    }

    public function testCdnFromPlugin(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook(
            'CONFUTIL_CDN_SELECT',
            'BEFORE',
            null,
            static function (Event $event): void {
                $event->preventDefault();
                /** @var array{versions: array<string, string>, src: string[]} $data */
                $data = &$event->data;
                $data['src'][] = 'https://cdn.example/' . implode('/', $data['versions']);
                $data['src'][] = 'https://cdn.example/' . implode('/', array_keys($data['versions']));
            }
        );

        $this->assertSame(
            ['https://cdn.example/1.2.3/4.5/', 'https://cdn.example/JQ_VERSION/UI/BROKEN'],
            (new JQueryUrls($this->file, '/wiki/'))->getUrls()
        );
    }

    public function testFromConfig(): void
    {
        $urls = getCdnUrls();

        $this->assertCount(1, $urls);
        $this->assertStringStartsWith(DOKU_BASE . 'lib/exe/jquery.php?tseed=', $urls[0]);
    }
}
