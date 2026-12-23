<?php

namespace dokuwiki\plugin\feedreader\test;

use dokuwiki\plugin\feedreader\FeedParser;
use dokuwiki\test\mock\LocalHttpServer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

#[Group('plugin_feedreader')]
#[Group('plugins')]
#[Group('bundled_plugins')]
class SyntaxTest extends \DokuWikiTest
{
    private const DEFAULTS = [
        'max' => 8,
        'reverse' => 0,
        'author' => 0,
        'date' => 0,
        'details' => 0,
        'nosort' => 0,
        'refresh' => 14400,
    ];

    private function render(string $text): string
    {
        return (string) p_render('xhtml', p_get_instructions($text), $info);
    }

    /**
     * @return array<string, array{string, array<string, int|string>}>
     */
    public static function provideParameters(): array
    {
        return [
            'none' => ['', []],
            'max items' => [' 5', ['max' => '5']],
            'all' => [
                ' 3 rev author date desc nosort 2h',
                [
                    'max' => '3',
                    'reverse' => 1,
                    'author' => 1,
                    'date' => 1,
                    'details' => 1,
                    'nosort' => 1,
                    'refresh' => 7200,
                ],
            ],
            'refresh in days' => [' 1d', ['refresh' => 86400]],
            'refresh minimum' => [' 1m', ['refresh' => 600]],
            'alias of desc' => [' detail', ['details' => 1]],
            'alias of author' => [' by', ['author' => 1]],
        ];
    }

    /**
     * @param array<string, int|string> $expected
     */
    #[DataProvider('provideParameters')]
    public function testParameters(string $parameters, array $expected): void
    {
        $match = '{{rss>http://example.com/feed' . $parameters . '}}';
        $calls = p_get_instructions('Foo ' . $match . ' Bar');

        $this->assertSame(
            ['document_start', 'p_open', 'cdata', 'p_close', 'plugin', 'p_open', 'cdata', 'p_close', 'document_end'],
            array_column($calls, 0)
        );
        $this->assertSame(
            [
                'feedreader',
                ['http://example.com/feed', array_merge(self::DEFAULTS, $expected)],
                DOKU_LEXER_SPECIAL,
                $match,
            ],
            $calls[4][1]
        );
    }

    public function testAddressIsRequired(): void
    {
        $this->assertNotContains('plugin', array_column(p_get_instructions('Foo {{rss>}} Bar'), 0));
    }

    public function testShowsItemsFromFeed(): void
    {
        $server = new LocalHttpServer(__DIR__ . '/feedserver/router.php');
        try {
            $html = $this->render('{{rss>' . $server->url . ' author desc}}');
            $first = $this->render('{{rss>' . $server->url . ' 1 reverse}}');
        } finally {
            $server->stop();
        }

        $this->assertMatchesRegularExpression(
            '/^<ul class="rss">.*Newer Item.*Two.*Older &amp; Item.*Jane.*One/s',
            trim($html)
        );
        $this->assertStringContainsString('href="http://example.com/1"', $html);
        $this->assertStringNotContainsString('<b>One', $html);
        $this->assertStringContainsString('Older', $first);
        $this->assertStringNotContainsString('Newer', $first);
    }

    public function testUnreachableFeedIsReported(): void
    {
        $html = $this->render('{{rss>http://127.0.0.1:1/feed}}');

        $this->assertStringContainsString('An error occurred while fetching this feed', $html);
        $this->assertStringContainsString('href="http://127.0.0.1:1/feed"', $html);
    }

    public function testMetadata(): void
    {
        global $ID;
        $ID = 'feedreader';
        saveWikiText($ID, '{{rss>http://example.com/feed 2h}}', 'test');

        $this->assertSame(['age' => 7200], p_get_metadata($ID, 'date valid', METADATA_RENDER_UNLIMITED));
        $this->assertSame(['http://example.com/feed' => true], p_get_metadata($ID, 'relation haspart'));
    }

    #[TestWith(['FeedParser'])]
    #[TestWith(['dokuwiki\Feed\FeedParser'])]
    public function testParserKeepsNamesUsedByOtherPlugins(string $name): void
    {
        $this->assertTrue(is_a($name, FeedParser::class, true));
    }
}
