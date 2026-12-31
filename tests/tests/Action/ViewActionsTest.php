<?php

namespace dokuwiki\test\Action;

use dokuwiki\Action\Export;
use dokuwiki\Extension\Event;
use dokuwiki\Search\Indexer;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Actions that show pages, lists, search results and exports
 */
class ViewActionsTest extends ActionTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        unset($_COOKIE['DOKU_PREFS']);
    }

    /**
     * @return array<string, array{string, array<string, string>, string}>
     */
    public static function contentProvider(): array
    {
        return [
            'show' => ['show', ['id' => 'wiki:syntax'], 'id="formatting_syntax"'],
            'index' => ['index', ['idx' => 'wiki'], 'href="/doku.php?id=wiki:syntax"'],
            'media manager' => ['media', [], 'id="mediamanager__page"'],
            'backlinks' => ['backlink', ['id' => 'wiki:syntax'], 'id="backlinks"'],
            'revisions' => ['revisions', ['id' => 'wiki:syntax'], 'id="page__revisions"'],
            'diff' => ['diff', ['id' => 'wiki:syntax'], 'class="table"'],
            'recent changes' => ['recent', [], 'id="dw__recent"'],
            'source' => ['source', ['id' => 'wiki:syntax'], 'id="wiki__text"'],
        ];
    }

    /**
     * @param array<string, string> $params
     */
    #[DataProvider('contentProvider')]
    public function testContent(string $act, array $params, string $expected): void
    {
        $this->assertSame($act, $this->dispatch($act, $params));
        $this->assertStringContainsString($expected, $this->content());
    }

    public function testDiffRemembersType(): void
    {
        $this->dispatch('diff', ['id' => 'wiki:syntax', 'difftype' => 'inline']);
        $this->assertSame('inline', get_doku_pref('difftype', null));
        $this->assertStringContainsString('<option selected="selected" value="inline" >', $this->content());

        $this->dispatch('diff', ['id' => 'wiki:syntax']);
        $this->assertStringContainsString('<option selected="selected" value="inline" >', $this->content());
    }

    public function testRecentRemembersType(): void
    {
        $this->dispatch('recent', ['show_changes' => 'pages']);
        $this->assertSame('pages', get_doku_pref('show_changes', null));
        $this->assertStringContainsString('<option selected="selected" value="pages" >', $this->content());

        $this->dispatch('recent');
        $this->assertStringContainsString('<option selected="selected" value="pages" >', $this->content());
    }

    public function testCheck(): void
    {
        $this->login('admin');

        $this->assertSame('show', $this->dispatch('check'));
        $this->assertContains('PHP version ' . phpversion(), $this->messages);
    }

    public function testCheckHidesVersionsFromUsers(): void
    {
        $this->login();

        $this->assertSame('show', $this->dispatch('check'));
        $this->assertNotContains('PHP version ' . phpversion(), $this->messages);
        $this->assertNotSame([], $this->messages);
    }

    /**
     * @return array<string, array{string, string|null, array<string, string>|null}>
     */
    public static function exportProvider(): array
    {
        return [
            'raw' => ['export_raw', 'Formatting Syntax', [
                'X-Robots-Tag' => 'noindex',
                'Content-Type' => 'text/plain; charset=utf-8',
                'Content-Disposition' => 'attachment; filename=syntax.txt',
            ]],
            'xhtml' => ['export_xhtml', 'id="formatting_syntax"', [
                'X-Robots-Tag' => 'noindex',
                'Content-Type' => 'text/html; charset=utf-8',
            ]],
            'xhtml body' => ['export_xhtmlbody', 'id="formatting_syntax"', [
                'X-Robots-Tag' => 'noindex',
                'Content-Type' => 'text/html; charset=utf-8',
            ]],
            // metadata is no export format
            'metadata' => ['export_metadata', null, ['X-Robots-Tag' => 'noindex']],
            // other formats come from renderer plugins with headers from the page metadata
            'renderer' => ['export_xhtmlsummary', 'Formatting Syntax', null],
        ];
    }

    /**
     * Record the export data and remove the output, so the export is not sent
     *
     * @return \ArrayObject<string, mixed>
     */
    private function catchExport(): \ArrayObject
    {
        global $EVENT_HANDLER;
        /** @var \ArrayObject<string, mixed> $exported */
        $exported = new \ArrayObject();
        $hook = function (Event $event) use ($exported) {
            if (!is_array($event->data)) return;
            // copy the values, the output is a reference
            foreach (['id', 'mode', 'headers', 'output'] as $key) {
                $exported[$key] = $event->data[$key];
            }
            $event->data['output'] = '';
        };
        $EVENT_HANDLER->register_hook('ACTION_EXPORT_POSTPROCESS', 'BEFORE', null, $hook);
        return $exported;
    }

    /**
     * @param array<string, string>|null $headers
     */
    #[DataProvider('exportProvider')]
    public function testExport(string $act, ?string $output, ?array $headers): void
    {
        $exported = $this->catchExport();

        // a plugin removing the output stops the export
        $this->assertSame('show', $this->dispatch($act, ['id' => 'wiki:syntax']));

        $this->assertSame('wiki:syntax', $exported['id']);
        $this->assertSame(substr($act, 7), $exported['mode']);
        $this->assertSame($headers, $exported['headers']);
        if ($output === null) {
            $this->assertNull($exported['output']);
        } else {
            $this->assertIsString($exported['output']);
            $this->assertStringContainsString($output, $exported['output']);
        }
    }

    /**
     * Run the export without ending the request
     *
     * @return array{array<mixed>, string} headers and content
     */
    private function sentExport(string $act): array
    {
        global $ACT;
        // a page cached in the same second as the settings are written is rendered again, with other footnote numbers
        $this->waitForTick();
        $ACT = $act;
        $export = new class ($act) extends Export {
            /** @var array<mixed> */
            public array $headers = [];

            public string $content = '';

            protected function send(array $headers, string $content): void
            {
                $this->headers = $headers;
                $this->content = $content;
            }
        };
        $this->prepare(['id' => 'wiki:syntax']);
        $this->newAction($export->preProcess(...));
        return [$export->headers, $export->content];
    }

    public function testXhtmlExportIsCompletePage(): void
    {
        [$headers, $html] = $this->sentExport('export_xhtml');

        $this->assertSame(['X-Robots-Tag' => 'noindex', 'Content-Type' => 'text/html; charset=utf-8'], $headers);
        $this->assertStringStartsWith(
            "<!DOCTYPE html>\n<html lang=\"en\" dir=\"ltr\">\n<head>\n" .
            "  <meta charset=\"utf-8\" />\n  <title>wiki:syntax</title>\n",
            $html
        );
        $body = p_wiki_xhtml('wiki:syntax', '', false);
        $this->assertStringEndsWith("$body</div>\n</body>\n</html>\n", $html);
        $this->assertMatchesRegularExpression(
            '#<meta name="generator".*</head>\n<body>\n<div class="dokuwiki export">\n.*id="dw__toc".*<h1 #s',
            $html
        );
    }

    public function testXhtmlBodyExportHasNoWrapper(): void
    {
        [, $html] = $this->sentExport('export_xhtmlbody');

        $this->assertSame(p_wiki_xhtml('wiki:syntax', '', false), $html);
    }

    public function testExportOfOldRevision(): void
    {
        saveWikiText('export:page', 'old', 'created');
        $rev = filemtime(wikiFN('export:page'));
        $this->waitForTick();
        saveWikiText('export:page', 'new', 'changed');
        $exported = $this->catchExport();

        $this->dispatch('export_raw', ['id' => 'export:page', 'rev' => (string)$rev]);
        $this->assertSame('old', $exported['output']);
    }

    public function testSearchShowsResults(): void
    {
        global $conf;
        (new Indexer())->addPage('wiki:syntax');

        $this->assertSame('search', $this->dispatch('search', ['id' => $conf['start'], 'q' => 'syntax']));

        $html = $this->content();
        $this->assertStringContainsString('<strong class="search_hit">syntax</strong>', $html);
        $this->assertStringContainsString('href="/doku.php?id=wiki:syntax', $html);
    }

    public function testSearchFromOtherPageRedirectsToQuery(): void
    {
        $_SERVER['QUERY_STRING'] = 'do=search&id=foo+bar';

        $redirects = $this->redirects(fn() => $this->dispatch('search', ['do' => 'search', 'id' => 'foo bar']));

        $this->assertSame([wl('foo_bar', ['do' => 'search', 'q' => 'foo bar'], true, '&')], $redirects);
    }

    public function testSearchWithoutQuery(): void
    {
        global $conf;
        $this->assertSame('show', $this->dispatch('search', ['id' => $conf['start'], 'q' => ' ']));
    }

    /**
     * @return array<string, array{string, string, array<string, string|int>, string}>
     */
    public static function queryProvider(): array
    {
        return [
            'exact' => ['foo bar', 'start', [], 'foo bar'],
            'contains' => ['foo bar', 'start', ['search_fragment' => 'contains'], '*foo* *bar*'],
            'starts with' => ['foo', 'start', ['search_fragment' => 'starts_with'], 'foo*'],
            'ends with' => ['foo', 'start', ['search_fragment' => 'ends_with'], '*foo'],
            'wildcard given' => ['fo* bar', 'start', ['search_fragment' => 'contains'], 'fo* bar'],
            'namespace parts' => [
                'foo @a ns:b ^c -ns:d',
                'start',
                ['search_fragment' => 'contains'],
                '*foo* @a ns:b ^c -ns:d',
            ],
            'limited to namespace' => ['foo', 'a:b:c:page', ['search_nslimit' => 2], 'foo @a:b'],
            'namespace limit at top level' => ['foo', 'page', ['search_nslimit' => 2], 'foo'],
            'namespace given' => ['foo @x', 'a:page', ['search_nslimit' => 1], 'foo @x'],
            'no namespace limit' => ['foo', 'a:page', ['search_nslimit' => 0], 'foo'],
        ];
    }

    /**
     * The query is extended by the configured defaults
     *
     * @param array<string, string|int> $config
     */
    #[DataProvider('queryProvider')]
    public function testSearchQuery(string $query, string $id, array $config, string $expected): void
    {
        global $conf, $QUERY;
        $conf = array_merge($conf, $config);
        $conf['start'] = $id; // no redirect to the start page

        $this->dispatch('search', ['id' => $id, 'q' => $query]);
        $this->assertSame($expected, $QUERY);
    }

    public function testSearchQueryFromSearchForm(): void
    {
        global $conf, $QUERY;
        $conf['search_fragment'] = 'contains';

        // the advanced search tools send the query as it should be used
        $this->dispatch('search', ['id' => $conf['start'], 'q' => 'foo', 'sf' => '1']);
        $this->assertSame('foo', $QUERY);
    }

    public function testDiffShowsIntro(): void
    {
        $this->dispatch('diff', ['id' => 'wiki:syntax']);

        $this->assertStringContainsString('This shows you the differences between two versions', $this->content());
    }

    public function testRevisionsListStartsWithCurrentVersion(): void
    {
        $this->dispatch('revisions', ['id' => 'wiki:syntax']);

        $this->assertStringContainsString('(current)', $this->content());
    }

    public function testSearchWithQueryIsNotRedirected(): void
    {
        $_SERVER['QUERY_STRING'] = 'do=search&id=wiki:syntax&q=foo';

        $redirects = $this->redirects(fn() => $this->dispatch('search', ['id' => 'wiki:syntax', 'q' => 'foo']));

        $this->assertSame([], $redirects);
    }
}
