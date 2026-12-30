<?php

namespace dokuwiki\test\Metadata;

use dokuwiki\Extension\Event;
use dokuwiki\Metadata\MetadataRenderer;
use DokuWikiTest;
use RuntimeException;

class MetadataRendererTest extends DokuWikiTest
{
    private const ORIGINAL = ['current' => ['old' => 1], 'persistent' => ['kept' => 2]];

    public function setUp(): void
    {
        parent::setUp();
        io_saveFile(wikiFN('render:page'), "====== Heading ======\n");
    }

    /**
     * @param callable(Event): void $handler
     */
    private function handle(string $time, callable $handler): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('PARSER_METADATA_RENDER', $time, null, $handler);
    }

    public function testRender(): void
    {
        global $ID, $METADATA_RENDERERS;
        $ID = 'other';

        $meta = (new MetadataRenderer())->render('render:page', self::ORIGINAL);

        $this->assertIsArray($meta['current'] ?? null);
        $this->assertSame('Heading', $meta['current']['title'] ?? null);
        $this->assertArrayNotHasKey('old', $meta['current']);
        $this->assertIsArray($meta['persistent'] ?? null);
        $this->assertSame(2, $meta['persistent']['kept'] ?? null);
        $this->assertSame('other', $ID);
        $this->assertArrayNotHasKey('render:page', (array)$METADATA_RENDERERS);
    }

    public function testMissingPageHasNoMetadata(): void
    {
        $this->assertNull((new MetadataRenderer())->render('render:missing', self::ORIGINAL));
    }

    public function testNestedCallReturnsTheOriginal(): void
    {
        $nested = null;
        $this->handle('AFTER', function () use (&$nested): void {
            $nested = (new MetadataRenderer())->render('render:page', self::ORIGINAL);
        });

        (new MetadataRenderer())->render('render:page', self::ORIGINAL);

        $this->assertSame(self::ORIGINAL, $nested);
    }

    public function testHandlerReplacesTheRendering(): void
    {
        $this->handle('BEFORE', static function (Event $event): void {
            /** @var array{page: string} $data */
            $data = $event->data;
            $event->preventDefault();
            $event->result = ['current' => ['page' => $data['page']], 'persistent' => []];
        });

        $this->assertSame(
            ['current' => ['page' => 'render:page'], 'persistent' => []],
            (new MetadataRenderer())->render('render:page', self::ORIGINAL)
        );
    }

    public function testGlobalsAreRestoredAfterAnException(): void
    {
        global $ID, $METADATA_RENDERERS;
        $ID = 'other';
        $this->handle('BEFORE', static function (): void {
            throw new RuntimeException('broken plugin');
        });

        try {
            (new MetadataRenderer())->render('render:page', self::ORIGINAL);
            $this->fail('The exception is missing');
        } catch (RuntimeException) {
            $this->assertSame('other', $ID);
            $this->assertArrayNotHasKey('render:page', (array)$METADATA_RENDERERS);
        }
    }
}
