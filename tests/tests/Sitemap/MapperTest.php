<?php

namespace dokuwiki\test\Sitemap;

use dokuwiki\Extension\Event;
use dokuwiki\Logger;
use dokuwiki\Search\Indexer;
use dokuwiki\Sitemap\Mapper;
use DokuWikiTest;

/**
 * Generating the sitemap from the page index
 */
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

    public function testPingRequestsEverySearchEngine(): void
    {
        global $EVENT_HANDLER;
        $requested = [];
        $after = false;
        $EVENT_HANDLER->register_hook('SITEMAP_PING', 'BEFORE', null, static function (Event $event) {
            /** @var array{ping_urls: array<string, string>} $data */
            $data = &$event->data;
            $data['ping_urls'] = ['one' => 'https://ping.invalid/one', 'two' => 'https://ping.invalid/two'];
        });
        $EVENT_HANDLER->register_hook('SITEMAP_PING', 'AFTER', null, static function () use (&$after) {
            $after = true;
        });
        $EVENT_HANDLER->register_hook(
            'HTTPCLIENT_REQUEST_SEND',
            'BEFORE',
            null,
            static function (Event $event) use (&$requested) {
                /** @var array{url: string} $data */
                $data = &$event->data;
                $requested[] = $data['url'];
                $data['url'] = 'https://127.0.0.1:1/'; // closed port, fails at once
            }
        );

        $this->assertTrue(Mapper::pingSearchEngines());
        $this->assertSame(['https://ping.invalid/one', 'https://ping.invalid/two'], $requested);
        $this->assertTrue($after);
    }

    public function testPingIsHandledByPlugins(): void
    {
        global $EVENT_HANDLER;
        $urls = [];
        $EVENT_HANDLER->register_hook('SITEMAP_PING', 'BEFORE', null, static function (Event $event) use (&$urls) {
            /** @var array{ping_urls: array<string, string>} $data */
            $data = $event->data;
            $urls = $data['ping_urls'];
            $event->preventDefault(); // no requests to the search engines
        });

        $this->assertTrue(Mapper::pingSearchEngines());
        $encoded = urlencode(wl('', ['do' => 'sitemap'], true, '&'));
        $this->assertSame([
            'google' => 'https://www.google.com/ping?sitemap=' . $encoded,
            'yandex' => 'https://webmaster.yandex.com/ping?sitemap=' . $encoded,
        ], $urls);
    }
}
