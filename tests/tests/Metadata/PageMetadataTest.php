<?php

namespace dokuwiki\test\Metadata;

use dokuwiki\Extension\Event;
use dokuwiki\Metadata\PageMetadata;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class PageMetadataTest extends DokuWikiTest
{
    private static int $count = 0;

    private int $rendered = 0;
    private string $one;
    private string $two;

    public function setUp(): void
    {
        global $EVENT_HANDLER;
        parent::setUp();
        $this->one = 'meta:one' . ++self::$count;
        $this->two = 'meta:two' . self::$count;
        io_saveFile(wikiFN($this->one), "====== one ======\n[[start]]");
        io_saveFile(wikiFN($this->two), "====== two ======\n[[start]]");
        // newer than any cache: p_get_metadata() called inside may render the page first and make the cache valid
        touch(wikiFN($this->one), time() + 50);
        touch(wikiFN($this->two), time() + 50);
        clearstatcache();
        $EVENT_HANDLER->register_hook('PARSER_METADATA_RENDER', 'AFTER', null, function (): void {
            $this->rendered++;
        });
    }

    /**
     * @param array<string, mixed> $current
     * @param array<string, mixed> $persistent
     */
    private function save(string $id, array $current, array $persistent = []): void
    {
        p_save_metadata($id, ['current' => $current, 'persistent' => $persistent]);
    }

    /**
     * @return array<string, array{int, int, string|null}>
     */
    public static function provideRenderFlags(): array
    {
        return [
            'never' => [METADATA_DONT_RENDER, 5, null],
            'simple cache' => [METADATA_RENDER_USING_SIMPLE_CACHE, 5, 'one'],
            'cache' => [METADATA_RENDER_USING_CACHE, 5, 'one'],
            'limit reached' => [METADATA_RENDER_USING_CACHE, 0, null],
            'without a limit' => [METADATA_RENDER_USING_CACHE | METADATA_RENDER_UNLIMITED, 0, 'one'],
        ];
    }

    #[DataProvider('provideRenderFlags')]
    public function testGetRendersThePage(int $render, int $limit, ?string $expected): void
    {
        $this->assertSame($expected, (new PageMetadata($limit))->get($this->one, 'title', $render));
    }

    public function testRenderLimitCountsPages(): void
    {
        $metadata = new PageMetadata(1);

        $this->assertSame('one', $metadata->get($this->one, 'title', METADATA_RENDER_USING_CACHE));
        $this->assertNull($metadata->get($this->two, 'title', METADATA_RENDER_USING_CACHE));
    }

    public function testEachPageIsRenderedOnce(): void
    {
        $once = new PageMetadata(5);
        $always = new PageMetadata(5, false);

        foreach ([$once, $always] as $metadata) {
            foreach ([1, 2] as $ignored) {
                $metadata->get($this->one, 'title', METADATA_RENDER_USING_SIMPLE_CACHE);
                touch(wikiFN($this->one), time() + 100);
                clearstatcache();
            }
        }

        $this->assertSame(3, $this->rendered);
    }

    public function testMetadataIsKeptWhenAPluginPreventsRendering(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook(
            'PARSER_METADATA_RENDER',
            'BEFORE',
            null,
            static fn(Event $event) => $event->preventDefault()
        );
        $this->save($this->one, ['title' => 'Kept'], ['title' => 'Kept']);
        touch(wikiFN($this->one), time() + 100);
        clearstatcache();

        $this->assertSame('Kept', (new PageMetadata(5))->get($this->one, 'title', METADATA_RENDER_USING_CACHE));
        $this->assertSame(['title' => 'Kept'], p_read_metadata($this->one)['persistent']);
    }

    public function testSetWithRenderingKeepsTheMetadataOfMissingPages(): void
    {
        $this->save('meta:missing', ['a' => 1], ['a' => 1]);

        (new PageMetadata(5))->set('meta:missing', ['x' => 1], true);

        $expected = ['a' => 1, 'x' => 1];
        $this->assertSame(['current' => $expected, 'persistent' => $expected], p_read_metadata('meta:missing'));
    }

    public function testSetBeforeTheRendererStarted(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('PARSER_METADATA_RENDER', 'BEFORE', null, function (): void {
            (new PageMetadata(5))->set($this->one, ['x' => 1]);
        });

        $meta = p_render_metadata($this->one, ['current' => [], 'persistent' => []]);

        $this->assertSame(1, $meta['persistent']['x'] ?? null);
        $this->assertFileDoesNotExist(metaFN($this->one, '.meta'));
    }

    public function testSubkeyOfATextIsMissing(): void
    {
        $this->save('meta:keys', ['title' => 'Title']);

        $this->assertNull((new PageMetadata(5))->get('meta:keys', 'title 0', METADATA_RENDER_USING_CACHE));
    }

    /**
     * @return array<string, array{mixed, mixed, mixed}>
     */
    public static function provideRelations(): array
    {
        $references = ['references' => ['a' => true]];
        return [
            'text is ignored' => [$references, 'x', $references],
            'after a purge' => ['', $references, $references],
        ];
    }

    #[DataProvider('provideRelations')]
    public function testSetRelation(mixed $old, mixed $change, mixed $new): void
    {
        $this->save('meta:set', ['relation' => $old], ['relation' => $old]);

        $this->assertTrue((new PageMetadata(5))->set('meta:set', ['relation' => $change]));
        $this->assertSame(
            ['current' => ['relation' => $new], 'persistent' => ['relation' => $new]],
            p_read_metadata('meta:set')
        );
    }
}
