<?php

namespace dokuwiki\test\inc;

use dokuwiki\Cache\CacheRenderer;
use dokuwiki\Extension\Event;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Metadata of pages as the functions of inc/parserutils.php read, change and render them
 */
class MetadataFunctionsTest extends DokuWikiTest
{
    use MessageCollector;

    private const EMPTY = ['current' => [], 'persistent' => []];

    private static int $count = 0;

    private int $rendered = 0;
    private string $page;

    public function setUp(): void
    {
        global $EVENT_HANDLER;
        parent::setUp();
        $this->collectMessages();
        $this->page = 'metafunctions:page' . ++self::$count;
        io_saveFile(wikiFN($this->page), "====== Heading ======\n[[start]]");
        $EVENT_HANDLER->register_hook('PARSER_METADATA_RENDER', 'AFTER', null, function (): void {
            $this->rendered++;
        });
    }

    /**
     * @param callable(Event): void $handler
     */
    private function handle(string $time, callable $handler): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('PARSER_METADATA_RENDER', $time, null, $handler);
    }

    private function changePage(): void
    {
        touch(wikiFN($this->page), time() + 100);
        clearstatcache();
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function provideKeys(): array
    {
        return [
            'value' => ['title', 'Title'],
            'subkey' => ['date created', 5],
            'spaces around' => ['  date   created', 5],
            'the subkey may have a space' => ['date last change', 7],
            'missing' => ['nothing', null],
            'missing subkey' => ['date nothing', null],
            'everything' => ['', ['title' => 'Title', 'date' => ['created' => 5, 'last change' => 7]]],
        ];
    }

    #[DataProvider('provideKeys')]
    public function testGetByKey(string $key, mixed $expected): void
    {
        $current = ['title' => 'Title', 'date' => ['created' => 5, 'last change' => 7]];
        p_save_metadata('metafunctions:keys', ['current' => $current, 'persistent' => ['nothing' => 1]]);

        $this->assertSame($expected, p_get_metadata('metafunctions:keys', $key));
    }

    /**
     * @return array<string, array{int|bool, string|null}>
     */
    public static function provideRenderFlags(): array
    {
        return [
            'never' => [METADATA_DONT_RENDER, null],
            'simple cache' => [METADATA_RENDER_USING_SIMPLE_CACHE, 'Heading'],
            'cache' => [METADATA_RENDER_USING_CACHE, 'Heading'],
            'without a limit' => [METADATA_RENDER_USING_CACHE | METADATA_RENDER_UNLIMITED, 'Heading'],
            'false' => [false, null],
            'true' => [true, 'Heading'],
        ];
    }

    #[DataProvider('provideRenderFlags')]
    public function testGetRendersThePage(int|bool $render, ?string $expected): void
    {
        $this->assertSame($expected, p_get_metadata($this->page, 'title', $render));
        $this->assertSame($expected === null ? 0 : 1, $this->rendered);
        $this->assertSame($expected !== null, file_exists(metaFN($this->page, '.meta')));
    }

    public function testFirstHeading(): void
    {
        $this->assertNull(p_get_first_heading($this->page, METADATA_DONT_RENDER));
        $this->assertSame('Heading', p_get_first_heading(strtoupper($this->page)));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function provideCaches(): array
    {
        return [
            'simple cache' => [METADATA_RENDER_USING_SIMPLE_CACHE],
            'cache' => [METADATA_RENDER_USING_CACHE],
        ];
    }

    #[DataProvider('provideCaches')]
    public function testOnlyChangedPagesAreRenderedAgain(int $render): void
    {
        touch(wikiFN($this->page), time() - 100);
        clearstatcache();
        p_get_metadata($this->page, 'title', $render);
        touch((new CacheRenderer($this->page, wikiFN($this->page), 'metadata'))->cache, time() + 50);
        clearstatcache();
        p_get_metadata($this->page, 'title', $render);
        $this->assertSame(1, $this->rendered);

        $this->changePage();
        p_get_metadata($this->page, 'title', $render);
        $this->assertSame(2, $this->rendered);
    }

    public function testNoOtherPageIsRenderedDuringTheRendering(): void
    {
        $other = $this->page . 'other';
        io_saveFile(wikiFN($other), "====== Other ======\n");
        $title = 'unset';
        $this->handle('BEFORE', static function () use ($other, &$title): void {
            $title = p_get_metadata($other, 'title');
        });

        p_get_metadata($this->page);

        $this->assertNull($title);
        $this->assertSame('Other', p_get_metadata($other, 'title'));
    }

    public function testFailedSaveShowsAMessage(): void
    {
        global $conf;
        $conf['metadir'] = wikiFN($this->page); // no directory

        $this->assertSame('Heading', p_get_metadata($this->page, 'title'));
        $this->assertStringContainsString('Unable to save metadata file.', implode("\n", $this->messages));
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, array<string, mixed>}>
     */
    public static function provideChanges(): array
    {
        $references = ['references' => ['a' => true]];
        return [
            'value' => [['title' => 'Old', 'x' => 1], ['title' => 'New'], ['title' => 'New', 'x' => 1]],
            'array is replaced' => [['x' => ['a' => 1]], ['x' => ['b' => 1]], ['x' => ['b' => 1]]],
            'date is merged' => [
                ['date' => ['created' => 1]],
                ['date' => ['modified' => 2]],
                ['date' => ['created' => 1, 'modified' => 2]],
            ],
            'numeric user names are merged' => [
                ['contributor' => [1 => 'One']],
                ['contributor' => [2 => 'Two', 1 => 'First']],
                ['contributor' => [1 => 'First', 2 => 'Two']],
            ],
            'description must be an array' => [
                ['description' => ['abstract' => 'x']],
                ['description' => 'y'],
                ['description' => ['abstract' => 'x']],
            ],
            'new date' => [[], ['date' => ['created' => 1]], ['date' => ['created' => 1]]],
            'relations are merged' => [
                ['relation' => $references],
                ['relation' => ['references' => ['b' => false], 'media' => ['c' => true]]],
                ['relation' => ['references' => ['a' => true, 'b' => false], 'media' => ['c' => true]]],
            ],
            'relation with a single value' => [
                ['relation' => ['firstimage' => 'a.png']],
                ['relation' => ['firstimage' => 'b.png']],
                ['relation' => ['firstimage' => 'b.png']],
            ],
            'relation without content' => [[], ['relation' => []], []],
            'nothing' => [['x' => 1], [], ['x' => 1]],
        ];
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, mixed> $change
     * @param array<string, mixed> $new
     */
    #[DataProvider('provideChanges')]
    public function testSet(array $old, array $change, array $new): void
    {
        $id = 'metafunctions:set';
        p_save_metadata($id, ['current' => $old, 'persistent' => $old]);

        $this->assertTrue(p_set_metadata($id, $change, false, false));
        $this->assertSame(['current' => $new, 'persistent' => $old], p_read_metadata($id));

        $this->assertTrue(p_set_metadata($id, $change));
        $this->assertSame(['current' => $new, 'persistent' => $new], p_read_metadata($id));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function provideInvalidData(): array
    {
        return ['text' => ['text'], 'nothing' => [null]];
    }

    #[DataProvider('provideInvalidData')]
    public function testSetNeedsAnArray(mixed $data): void
    {
        $this->assertFalse(p_set_metadata($this->page, $data));
        $this->assertFileDoesNotExist(metaFN($this->page, '.meta'));
    }

    public function testUnchangedMetadataIsNotSaved(): void
    {
        $this->assertTrue(p_set_metadata($this->page, []));
        $this->assertFileDoesNotExist(metaFN($this->page, '.meta'));
    }

    public function testSetRendersFirst(): void
    {
        $this->assertTrue(p_set_metadata($this->page, ['x' => 1], true));

        $meta = p_read_metadata($this->page);
        $this->assertSame(['Heading', 1], [$meta['current']['title'], $meta['current']['x']]);
        $this->assertSame(1, $meta['persistent']['x']);
    }

    public function testSetDuringTheRendering(): void
    {
        $this->handle('BEFORE', function (): void {
            p_set_metadata($this->page, ['kept' => 1]);
            p_set_metadata($this->page, ['lost' => 1], false, false);
        });

        $meta = p_render_metadata($this->page, self::EMPTY);

        $this->assertIsArray($meta);
        $this->assertSame(1, $meta['persistent']['kept'] ?? null);
        $this->assertSame(1, $meta['current']['kept'] ?? null);
        $this->assertArrayNotHasKey('lost', $meta['current']);
        $this->assertFileDoesNotExist(metaFN($this->page, '.meta'));
    }

    public function testPurgeKeepsThePersistentValues(): void
    {
        $current = ['title' => 'T', 'relation' => ['a' => 1]];
        p_save_metadata($this->page, ['current' => $current, 'persistent' => ['title' => 'T']]);

        $this->assertTrue(p_purge_metadata($this->page));
        $this->assertSame(
            ['current' => ['title' => '', 'relation' => ''], 'persistent' => ['title' => 'T']],
            p_read_metadata($this->page)
        );
    }

    public function testRequestedPagesStayInMemory(): void
    {
        global $cache_metadata, $INFO, $ID;
        $INFO = ['id' => $this->page];
        $meta = ['current' => ['title' => 'Title'], 'persistent' => []];

        $this->assertSame(self::EMPTY, p_read_metadata($this->page, true));
        $this->assertSame(self::EMPTY, p_read_metadata('metafunctions:other'));
        $this->assertTrue(p_save_metadata($this->page, $meta));
        $this->assertTrue(p_save_metadata('metafunctions:other', $meta));

        $this->assertSame($meta, $cache_metadata[$this->page]);
        $this->assertArrayNotHasKey('metafunctions:other', $cache_metadata);
        $this->assertSame(['id' => $this->page, 'meta' => ['title' => 'Title']], $INFO);

        $ID = 'metafunctions:other';
        p_get_metadata($ID);
        $this->assertSame($meta, $cache_metadata['metafunctions:other']);
    }

    public function testRender(): void
    {
        global $ID, $METADATA_RENDERERS;
        $ID = 'other';
        $during = null;
        $nested = null;
        $this->handle('BEFORE', function (Event $event) use (&$during, &$nested): void {
            /** @var array{page: string} $data */
            $data = $event->data;
            $during = [$GLOBALS['ID'], $data['page']];
            $nested = p_render_metadata($this->page, self::EMPTY);
        });

        $meta = p_render_metadata($this->page, ['current' => ['old' => 1], 'persistent' => ['kept' => 2]]);

        $this->assertIsArray($meta);
        $this->assertSame(['current', 'persistent'], array_keys($meta));
        $this->assertSame('Heading', $meta['current']['title'] ?? null);
        $this->assertSame(2, $meta['current']['kept'] ?? null);
        $this->assertArrayNotHasKey('old', $meta['current']);
        $this->assertSame(2, $meta['persistent']['kept'] ?? null);
        $this->assertSame([$this->page, $this->page], $during);
        $this->assertSame(self::EMPTY, $nested);
        $this->assertSame('other', $ID);
        $this->assertArrayNotHasKey($this->page, (array)$METADATA_RENDERERS);
    }

    public function testMissingPageIsNotRendered(): void
    {
        global $ID;
        $ID = 'other';

        $this->assertNull(p_render_metadata('metafunctions:missing', self::EMPTY));
        $this->assertSame('other', $ID);
    }

    public function testPluginReplacesTheRendering(): void
    {
        $result = ['current' => ['title' => 'Plugin'], 'persistent' => []];
        $this->handle('BEFORE', static function (Event $event) use ($result): void {
            $event->preventDefault();
            $event->result = $result;
        });

        $this->assertSame($result, p_render_metadata($this->page, self::EMPTY));
    }
}
