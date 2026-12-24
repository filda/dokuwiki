<?php

namespace dokuwiki\plugin\xmlsitemap\test;

use dokuwiki\Extension\Event;
use dokuwiki\Logger;
use dokuwiki\Search\Indexer;
use dokuwiki\plugin\xmlsitemap\Mapper;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\Group;

/**
 * Generating the sitemap from the page index
 */
#[Group('plugin_xmlsitemap')]
#[Group('plugins')]
#[Group('bundled_plugins')]
class MapperTest extends DokuWikiTest
{
    public function setUp(): void
    {
        parent::setUp();
        global $conf, $AUTH_ACL;
        // every test builds its own index and sitemap
        self::setupDataDir();
        $conf['sitemap'] = 1;
        $conf['compression'] = 0;
        $conf['hidepages'] = '^:hidden:';
        $AUTH_ACL = ["*\t@ALL\t1", "private:*\t@ALL\t0"];
        // a public page after the skipped ones must still be listed
        foreach (['sitemap:page', 'hidden:page', 'private:page', 'sitemap:last'] as $id) {
            saveWikiText($id, 'text', 'create');
            (new Indexer())->addPage($id);
        }
        // indexed, but deleted outside DokuWiki later
        saveWikiText('sitemap:gone', 'text', 'create');
        (new Indexer())->addPage('sitemap:gone');
        unlink(wikiFN('sitemap:gone'));
    }

    public function testGeneratesPublicPages(): void
    {
        $this->assertTrue(Mapper::generate());

        $xml = (string)file_get_contents(Mapper::getFilePath());
        $this->assertStringStartsWith(
            '<?xml version="1.0" encoding="UTF-8"?>' . NL .
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . NL,
            $xml
        );
        $this->assertStringContainsString('<loc>' . wl('sitemap:page', '', true) . '</loc>', $xml);
        $this->assertStringContainsString('<loc>' . wl('sitemap:last', '', true) . '</loc>', $xml);
        $this->assertStringNotContainsString('hidden', $xml);
        $this->assertStringNotContainsString('private', $xml);
        $this->assertStringNotContainsString('gone', $xml);
        $this->assertStringEndsWith('</urlset>' . NL, $xml);
    }

    public function testUpToDateSitemapIsKept(): void
    {
        global $conf;
        $this->assertTrue(Mapper::generate());
        $this->assertFalse(Mapper::generate());

        // older than the configured number of days
        touch(Mapper::getFilePath(), time() - 2 * 86400);
        clearstatcache();
        $this->assertTrue(Mapper::generate());

        $conf['sitemap'] = 3;
        $this->assertFalse(Mapper::generate());

        // two days old is still fresh when the sitemap is rebuilt every three days
        touch(Mapper::getFilePath(), time() - 2 * 86400);
        clearstatcache();
        $this->assertFalse(Mapper::generate());
    }

    public function testDebugLog(): void
    {
        global $conf, $EVENT_HANDLER;
        $messages = [];
        $collect = static function (Event $event) use (&$messages) {
            /** @var array{facility: string, message: string} $data */
            $data = $event->data;
            if ($data['facility'] === Logger::LOG_DEBUG) $messages[] = $data['message'];
            $event->preventDefault(); // nothing written to the log files
        };
        $EVENT_HANDLER->register_hook('LOGGER_DATA_FORMAT', 'BEFORE', null, $collect);
        // the logger reads dontlog only once per facility
        $conf['dontlog'] = '';
        $instances = new \ReflectionProperty(Logger::class, 'instances');
        $before = $instances->getValue();
        $instances->setValue(null, []);
        try {
            Mapper::generate();
            Mapper::generate();
        } finally {
            $instances->setValue(null, $before);
        }

        $sitemap = Mapper::getFilePath();
        $this->assertSame([
            "Sitemapper::generate(): using $sitemap",
            'Sitemapper::generate(): creating sitemap using 5 pages',
            'Sitemapper::generate(): Sitemap up to date',
        ], $messages);
    }

    public function testEmptySitemapFileIsRebuilt(): void
    {
        io_saveFile(Mapper::getFilePath(), '');
        clearstatcache();

        $this->assertTrue(Mapper::generate());
        $this->assertStringContainsString('<urlset', (string)file_get_contents(Mapper::getFilePath()));
    }

    public function testPluginsSeeTheResult(): void
    {
        global $EVENT_HANDLER;
        $result = null;
        $EVENT_HANDLER->register_hook('SITEMAP_GENERATE', 'AFTER', null, static function (Event $event) use (&$result) {
            $result = $event->result;
        });

        $this->assertTrue(Mapper::generate());
        $this->assertTrue($result);
    }

    public function testDisabled(): void
    {
        global $conf;
        $conf['sitemap'] = 0;
        $this->assertFalse(Mapper::generate());

        $conf['sitemap'] = 'daily';
        $this->assertFalse(Mapper::generate());
        $this->assertFileDoesNotExist(Mapper::getFilePath());
    }

    public function testCompressedSitemap(): void
    {
        global $conf;
        $conf['compression'] = 'gz';

        $this->assertTrue(Mapper::sitemapIsCompressed());
        $this->assertStringEndsWith('/sitemap.xml.gz', Mapper::getFilePath());
        $this->assertTrue(Mapper::generate());
        $this->assertStringContainsString('<urlset', (string)io_readFile(Mapper::getFilePath()));

        $conf['compression'] = 'bz2';
        $this->assertTrue(Mapper::sitemapIsCompressed());
        $conf['compression'] = 0;
        $this->assertFalse(Mapper::sitemapIsCompressed());
        $this->assertStringEndsWith('/sitemap.xml', Mapper::getFilePath());
    }

    public function testPluginsCanChangeTheItems(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('SITEMAP_GENERATE', 'BEFORE', null, static function (Event $event) {
            /** @var array{items: array<mixed>} $data */
            $data = &$event->data;
            $data['items'] = [];
        });

        $this->assertTrue(Mapper::generate());
        $this->assertStringNotContainsString('<url>', (string)file_get_contents(Mapper::getFilePath()));
    }

    public function testPluginsCanAddItemsUnderTheDokuWikiName(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('SITEMAP_GENERATE', 'BEFORE', null, static function (Event $event) {
            /** @var class-string $class */
            $class = 'dokuwiki\\Sitemap\\Item';
            /** @var array{items: array<mixed>} $data */
            $data = &$event->data;
            $data['items'][] = new $class('https://example.com/added', 1700000000);
        });

        $this->assertTrue(Mapper::generate());
        $this->assertStringContainsString(
            '<loc>https://example.com/added</loc>',
            (string)file_get_contents(Mapper::getFilePath())
        );
    }

    public function testPluginsCanPreventSaving(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('SITEMAP_GENERATE', 'BEFORE', null, static function (Event $event) {
            $event->preventDefault();
        });

        // the plugin decides the result, nothing set means null
        $this->assertNotTrue(Mapper::generate());
        $this->assertFileDoesNotExist(Mapper::getFilePath());
    }
}
