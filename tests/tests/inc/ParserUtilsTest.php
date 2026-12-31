<?php

namespace dokuwiki\test\inc;

use Doku_Renderer;
use Doku_Renderer_metadata;
use Doku_Renderer_xhtml;
use Doku_Renderer_xhtmlsummary;
use dokuwiki\Cache\CacheInstructions;
use dokuwiki\Cache\CacheRenderer;
use dokuwiki\Extension\Event;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Pages, texts and code as the functions of inc/parserutils.php render them
 */
class ParserUtilsTest extends DokuWikiTest
{
    use MessageCollector;

    private const REVISION = 1000000000;

    private static int $count = 0;

    private string $file;

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
        io_saveFile(wikiFN('parserutils:page'), 'current text');
        io_saveFile(wikiFN('parserutils:page', self::REVISION), 'old text');
        io_saveFile(
            metaFN('parserutils:deleted', '.changes'),
            self::REVISION . "\t127.0.0.1\tD\tparserutils:deleted\t\t\t\t\n"
        );
        $this->file = wikiFN('parserutils:file' . ++self::$count);
        $this->write('first');
    }

    /**
     * Writes a file that is older than caches created now
     */
    private function write(string $text, int $age = 100): void
    {
        io_saveFile($this->file, $text);
        touch($this->file, time() - $age);
        clearstatcache();
    }

    /**
     * @param array<mixed>|null $instructions
     */
    private function text(?array $instructions): string
    {
        return (string)json_encode($instructions);
    }

    /**
     * @param callable(Event): void $handler
     */
    private function handle(string $event, callable $handler): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook($event, 'BEFORE', null, $handler);
    }

    /**
     * @return array<string, array{string, int|string, string, string}>
     */
    public static function providePages(): array
    {
        return [
            'current' => ['parserutils:page', '', '', 'current text'],
            'old revision' => ['parserutils:page', self::REVISION, '', 'old text'],
            'at a date' => ['parserutils:page', '', '1000000000', 'current text'],
            'missing revision' => ['parserutils:page', 5, '', 'No such revision'],
            'missing page at a date' => ['parserutils:new', '', '1000000000', 'No such revision'],
            'deleted page' => ['parserutils:deleted', '', '', 'This page does not exist anymore'],
            'new page' => ['parserutils:new', '', '', 'This topic does not exist yet'],
        ];
    }

    #[DataProvider('providePages')]
    public function testPage(string $id, int|string $rev, string $dateAt, string $expected): void
    {
        global $ID;
        $ID = 'other';

        $this->assertStringContainsString($expected, (string)p_wiki_xhtml($id, $rev, true, $dateAt));
        $this->assertSame('other', $ID);
    }

    public function testMissingPageWithoutAnExcuse(): void
    {
        $this->assertSame('', p_wiki_xhtml('parserutils:new', '', false));
        $this->assertSame('', p_wiki_xhtml('parserutils:page', 5, false));
    }

    public function testPageIsRenderedWithItsOwnId(): void
    {
        global $ID;
        $ID = 'other';
        io_saveFile(wikiFN('parserutils:links'), '[[.:page]]');

        $this->assertStringContainsString('data-wiki-id="parserutils:page"', (string)p_wiki_xhtml('parserutils:links'));
    }

    public function testPluginReplacesALocalizedText(): void
    {
        $this->handle('PARSER_LOCALE_XHTML', static function (Event $event): void {
            /** @var array{id: string, html: string} $data */
            $data = &$event->data;
            $data['html'] = 'replaced ' . $data['id'];
            $event->preventDefault();
        });

        $this->assertSame('replaced edit', p_locale_xhtml('edit'));
    }

    public function testOutputIsCached(): void
    {
        global $conf;
        $conf['allowdebug'] = 1;
        $created = '~\n<!-- no cachefile used, but created \S+\.xhtml -->\n$~';

        $this->assertMatchesRegularExpression($created, (string)p_cached_output($this->file));
        touch((new CacheRenderer('', $this->file, 'xhtml'))->cache, time() + 100);
        clearstatcache();
        $this->assertMatchesRegularExpression(
            '~first.*\n<!-- cachefile \S+\.xhtml used -->\n$~s',
            (string)p_cached_output($this->file)
        );
        // another syntax has its own cache
        $this->assertMatchesRegularExpression($created, (string)p_cached_output($this->file, 'xhtml', '', 'md'));
        $this->assertStringNotContainsString('<!--', (string)p_cached_output($this->file, 'xhtmlsummary'));
    }

    public function testOutputHasNoCommentByDefault(): void
    {
        $this->assertStringNotContainsString('<!--', (string)p_cached_output($this->file));
    }

    public function testUncachedOutput(): void
    {
        global $conf;
        $conf['allowdebug'] = 1;
        $this->write('~~NOCACHE~~text');
        $cache = (new CacheRenderer('', $this->file, 'xhtml'))->cache;
        io_saveFile($cache, 'outdated');
        touch($cache, time() - 1000);
        clearstatcache();

        $this->assertStringEndsWith(
            "\n<!-- no cachefile used, caching forbidden -->\n",
            (string)p_cached_output($this->file)
        );
        $this->assertFileDoesNotExist($cache);
    }

    public function testInstructionsAreCached(): void
    {
        $this->assertSame([], p_cached_instructions($this->file, true));
        $this->assertStringContainsString('first', $this->text(p_cached_instructions($this->file)));

        touch((new CacheInstructions('', $this->file))->cache, time() + 50);
        $this->write('second');
        $this->assertStringContainsString('first', $this->text(p_cached_instructions($this->file)));
        $this->assertStringContainsString('second', $this->text(p_cached_instructions($this->file, false, '', 'md')));

        $this->write('third', -100);
        $this->assertStringContainsString('first', $this->text(p_cached_instructions($this->file, true)));
        $this->assertStringContainsString('third', $this->text(p_cached_instructions($this->file)));
    }

    public function testInstructionsOfAMissingFile(): void
    {
        $this->assertNull(p_cached_instructions('/missing'));
    }

    public function testFailedCacheShowsAMessage(): void
    {
        global $conf;
        $conf['cachedir'] = $this->file; // no directory

        $this->assertStringContainsString('first', $this->text(p_cached_instructions($this->file)));
        $this->assertStringContainsString('Unable to save cache file.', implode("\n", $this->messages));
    }

    /**
     * @return array<string, array{string, string|null, string, bool}>
     */
    public static function provideSyntaxes(): array
    {
        return [
            'configured' => ['md', null, '# Heading', true],
            'configured, other text' => ['md', null, '====== Heading ======', false],
            'given' => ['md', 'dw', '====== Heading ======', true],
            'given, other text' => ['md', 'dw', '# Heading', false],
        ];
    }

    #[DataProvider('provideSyntaxes')]
    public function testSyntax(string $configured, ?string $syntax, string $text, bool $expected): void
    {
        global $conf;
        $conf['syntax'] = $configured;

        $names = array_column(p_get_instructions($text . "\n", $syntax), 0);

        $this->assertSame($expected, in_array('header', $names, true));
    }

    public function testPluginChangesTheParsedText(): void
    {
        $this->handle('PARSER_WIKITEXT_PREPROCESS', static function (Event $event): void {
            $event->data = 'from a plugin';
        });

        $this->assertStringContainsString('from a plugin', $this->text(p_get_instructions('text')));
    }

    public function testInstructionsAreRendered(): void
    {
        $info = [];
        $html = p_render('xhtml', [
            ['document_start', [], 0],
            ['cdata', ['a<b'], 0],
            ['unknown_method', [], 0],
            ['linebreak', null, 0],
            ['nocache', [], 0],
            ['document_end', [], 0],
        ], $info);

        $this->assertSame("a&lt;b<br/>\n", $html);
        $this->assertSame(['cache' => false, 'toc' => true], $info);
    }

    public function testNothingToRender(): void
    {
        $info = ['unchanged'];

        $this->assertSame('', p_render('xhtml', null, $info));
        $this->assertSame('', p_render('xhtml', false, $info));
        $this->assertNull(p_render('unknown', [], $info));
        $this->assertSame(['unchanged'], $info);
    }

    public function testDateIsPassedToTheRenderer(): void
    {
        $link = [['internallink', ['wiki:syntax', 'x'], 0]];

        $this->assertStringContainsString('at=1000000000', (string)p_render('xhtml', $link, $info, '1000000000'));
        $this->assertStringNotContainsString('at=', (string)p_render('xhtml', $link, $info));
    }

    public function testRendererKnowsTheConfiguredLists(): void
    {
        $html = (string)p_render('xhtml', [
            ['smiley', [':-)'], 0],
            ['acronym', ['HTML'], 0],
            ['entity', ['->'], 0],
            ['interwikilink', ['doku>x', 'x', 'doku', 'x'], 0],
        ], $info);

        $this->assertStringContainsString('<img ', $html);
        $this->assertStringContainsString('<abbr title="HyperText Markup Language">HTML</abbr>', $html);
        $this->assertStringContainsString('→', $html);
        $this->assertStringContainsString('dokuwiki.org/x', $html);
    }

    public function testPluginChangesTheOutput(): void
    {
        $this->handle('RENDERER_CONTENT_POSTPROCESS', static function (Event $event): void {
            /** @var array{string, string} $data */
            $data = &$event->data;
            $data[1] = $data[0] . ':' . $data[1];
        });

        $this->assertSame('xhtml:x', p_render('xhtml', [['cdata', ['x'], 0]], $info));
    }

    /**
     * @return array<string, array{string, string, class-string<Doku_Renderer>, bool}>
     */
    public static function provideRenderers(): array
    {
        return [
            'configured' => ['xhtml', 'xhtmlsummary', Doku_Renderer_xhtmlsummary::class, true],
            'not configured' => ['metadata', '', Doku_Renderer_metadata::class, true],
            'replaced' => ['xhtml', 'missing', Doku_Renderer_xhtml::class, false],
        ];
    }

    /**
     * @param class-string<Doku_Renderer> $class
     */
    #[DataProvider('provideRenderers')]
    public function testRenderer(string $mode, string $configured, string $class, bool $cache): void
    {
        global $conf;
        $conf['renderer_' . $mode] = $configured;

        $renderer = p_get_renderer($mode);

        $this->assertNotNull($renderer);
        $this->assertSame($class, $renderer::class);
        $this->assertSame($cache, $renderer->info['cache']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideMissingRenderers(): array
    {
        return [
            'xhtml' => [
                'xhtml',
                "No renderer 'missing' found for mode 'xhtml', check your plugins and the 'renderer_xhtml' config "
                . 'setting.<br/>Attempting to fallback to the bundled renderer.',
            ],
            'other bundled format' => [
                'metadata',
                "No renderer 'missing' found for mode 'metadata', check your plugins."
                . '<br/>Attempting to fallback to the bundled renderer.',
            ],
            'unknown format' => ['odt', "No renderer 'missing' found for mode 'odt'"],
        ];
    }

    #[DataProvider('provideMissingRenderers')]
    public function testMissingRendererShowsAMessage(string $mode, string $message): void
    {
        global $conf;
        $conf['renderer_' . $mode] = 'missing';

        p_get_renderer($mode);

        $this->assertSame([$message], $this->messages);
    }

    public function testHighlightedCode(): void
    {
        global $conf;
        $conf['target']['extern'] = 'elsewhere';

        $html = p_xhtml_cached_geshi("  \n\nstrlen('a');\n  \n", 'PHP');

        $this->assertStringStartsWith('<pre class="code php"><a ', $html);
        $this->assertStringContainsString('target="elsewhere"', $html);
        $this->assertStringContainsString("<span class=\"st_h\">'a'</span>", $html);
        $this->assertStringEndsWith('</span></pre>', $html);
    }

    public function testWrapperOfHighlightedCode(): void
    {
        $this->assertSame('<code class="code text">a &lt; b</code>', p_xhtml_cached_geshi('a < b', 'text', 'code'));
        $this->assertSame('a &lt; b', p_xhtml_cached_geshi('a < b', 'text', ''));
    }

    public function testOptionsOfHighlightedCode(): void
    {
        $options = ['enable_line_numbers' => 1, 'start_line_numbers_at' => 7, 'unknown' => 1];

        $this->assertStringContainsString('<ol start="7">', p_xhtml_cached_geshi('a', 'text', 'pre', $options));
        $this->assertStringNotContainsString('<ol', p_xhtml_cached_geshi('a', 'text'));
    }

    public function testHighlightedCodeIsCached(): void
    {
        global $INPUT;
        $options = md5(serialize(null)); // NOSONAR part of the name of the cache file
        $file = getCacheName('text' . 'cached code' . $options, '.code');
        $cached = static function (int $time) use ($file): string {
            io_saveFile($file, 'from the cache');
            touch($file, $time);
            clearstatcache();
            return p_xhtml_cached_geshi('cached code', 'text', '');
        };

        $this->assertSame('from the cache', $cached(2000000000));
        // older than DokuWiki
        $this->assertSame('cached code', $cached(1));
        $this->assertSame('cached code', io_readFile($file, false));

        $INPUT->set('purge', 1);
        $this->assertSame('cached code', $cached(2000000000));
    }
}
