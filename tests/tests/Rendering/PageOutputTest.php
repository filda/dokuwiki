<?php

namespace dokuwiki\test\Rendering;

use dokuwiki\Cache\CacheRenderer;
use dokuwiki\Extension\Event;
use dokuwiki\Rendering\PageOutput;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class PageOutputTest extends DokuWikiTest
{
    private const REVISION = 1000000000;

    public function setUp(): void
    {
        parent::setUp();
        io_saveFile(wikiFN('output:page'), 'current text');
        io_saveFile(wikiFN('output:page', self::REVISION), 'old text');
        io_saveFile(metaFN('output:deleted', '.changes'), self::REVISION . "\t127.0.0.1\tD\toutput:deleted\t\t\t\t\n");
    }

    /**
     * @return array<string, array{string, int|string, int|string, string}>
     */
    public static function providePages(): array
    {
        return [
            'current' => ['output:page', '', '', 'current text'],
            'old revision' => ['output:page', self::REVISION, '', 'old text'],
            'at a date' => ['output:page', '', time(), 'current text'],
            'missing revision' => ['output:page', 5, '', "No such revision"],
            'deleted page' => ['output:deleted', '', '', 'This page does not exist anymore'],
            'new page' => ['output:new', '', '', 'This topic does not exist yet'],
        ];
    }

    #[DataProvider('providePages')]
    public function testGetPage(string $id, int|string $rev, int|string $dateAt, string $expected): void
    {
        global $ID;
        $ID = 'other';

        $this->assertStringContainsString($expected, (string)(new PageOutput())->getPage($id, $rev, true, $dateAt));
        $this->assertSame('other', $ID);
    }

    public function testMissingPageWithoutAnExcuse(): void
    {
        $output = new PageOutput();

        $this->assertSame('', $output->getPage('output:new', '', false));
        $this->assertSame('', $output->getPage('output:page', 5, false));
    }

    public function testHandlersChangeTheLocalizedText(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('PARSER_LOCALE_XHTML', 'BEFORE', null, static function (Event $event): void {
            /** @var array{id: string, html: string} $data */
            $data = &$event->data;
            $data['html'] = 'replaced ' . $data['id'];
            $event->preventDefault();
        });

        $this->assertSame('replaced edit', (new PageOutput())->getLocale('edit'));
        $this->assertSame('replaced edit', p_locale_xhtml('edit'));
    }

    public function testCacheFileIsShownInAComment(): void
    {
        $output = new PageOutput(true);
        $file = wikiFN('output:comment');
        io_saveFile($file, 'text');

        $this->assertMatchesRegularExpression(
            '~\n<!-- no cachefile used, but created \S+\.xhtml -->\n$~',
            (string)$output->getFile($file)
        );
        touch((new CacheRenderer('', $file, 'xhtml'))->cache, time() + 100);
        clearstatcache();
        $this->assertMatchesRegularExpression(
            '~\n<!-- cachefile \S+\.xhtml used -->\n$~',
            (string)$output->getFile($file)
        );
        $this->assertStringNotContainsString('<!--', (string)(new PageOutput())->getFile($file));
        $this->assertStringNotContainsString('<!--', (string)$output->getFile($file, 'xhtmlsummary'));
    }

    public function testUncachedPage(): void
    {
        $file = wikiFN('output:uncached');
        io_saveFile($file, '~~NOCACHE~~text');

        $this->assertStringEndsWith(
            "\n<!-- no cachefile used, caching forbidden -->\n",
            (string)(new PageOutput(true))->getFile($file)
        );
    }
}
