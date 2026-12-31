<?php

namespace dokuwiki\test\Rendering;

use dokuwiki\Cache\CacheInstructions;
use dokuwiki\Rendering\InstructionCache;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

class InstructionCacheTest extends DokuWikiTest
{
    use MessageCollector;

    private static int $count = 0;

    private string $file;

    public function setUp(): void
    {
        parent::setUp();
        $this->file = wikiFN('instructions:page' . ++self::$count);
        $this->write('first');
    }

    /**
     * Writes the page so that existing caches are outdated
     */
    private function write(string $text): void
    {
        io_saveFile($this->file, $text);
        touch($this->file, time() + 100);
        clearstatcache();
    }

    /**
     * @param array<mixed>|null $instructions
     */
    private function text(?array $instructions): string
    {
        return (string)json_encode($instructions);
    }

    public function testFileIsParsedOnce(): void
    {
        $cache = new InstructionCache();

        $this->assertStringContainsString('first', $this->text($cache->get($this->file)));
        $this->write('second');
        $this->assertStringContainsString('first', $this->text($cache->get($this->file)));
        $this->assertStringContainsString('second', $this->text($cache->get($this->file, false, '', 'md')));
        $this->assertStringContainsString('second', $this->text((new InstructionCache())->get($this->file)));
    }

    public function testFileIsParsedAgain(): void
    {
        $cache = new InstructionCache(false);

        $cache->get($this->file);
        $this->write('second');

        $this->assertStringContainsString('second', $this->text($cache->get($this->file)));
    }

    public function testCacheOnlyNeverParses(): void
    {
        $this->assertSame([], (new InstructionCache())->get($this->file, true));
    }

    public function testMissingFile(): void
    {
        $this->assertNull((new InstructionCache())->get('/missing'));
    }

    public function testDamagedCache(): void
    {
        io_saveFile((new CacheInstructions('', $this->file))->cache, serialize(false));

        $this->assertNull((new InstructionCache())->get($this->file, true));
    }

    public function testFailedSaveShowsAMessage(): void
    {
        global $conf;
        $this->collectMessages();
        $conf['cachedir'] = $this->file; // no directory

        $this->assertStringContainsString('first', $this->text((new InstructionCache())->get($this->file)));
        $this->assertStringContainsString('Unable to save cache file.', implode("\n", $this->messages));
    }
}
