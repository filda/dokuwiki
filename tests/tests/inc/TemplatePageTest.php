<?php

use dokuwiki\ActionRouter;
use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * Functions of inc/template.php that templates use for a page
 */
class TemplatePageTest extends DokuWikiTest
{
    public function setUp(): void
    {
        parent::setUp();
        global $ACT, $conf, $ID, $INFO, $QUERY, $REV, $TOC;
        $ID = 'tpl:page';
        $ACT = 'show';
        $REV = '';
        $QUERY = '';
        $TOC = null;
        $conf['template'] = 'dokuwiki';
        $conf['useacl'] = 0;
        $INFO = ['exists' => true, 'writable' => true, 'namespace' => 'tpl', 'rev' => '', 'lastmod' => 1_700_000_000];
    }

    /**
     * @param callable(): mixed $function
     */
    private function capture(callable $function): string
    {
        ob_start();
        $function();
        return (string)ob_get_clean();
    }

    public function testFilesOfTheTemplate(): void
    {
        global $conf;
        $dir = DOKU_INC . 'lib/tpl/';

        $this->assertSame($dir . 'dokuwiki/main.php', template('main.php'));
        $conf['template'] = 'missing';
        $this->assertSame($dir . 'dokuwiki/main.php', template('main.php'), 'the default template');
        $this->assertSame($dir . 'missing/', tpl_incdir());
        $this->assertSame($dir . 'other/', tpl_incdir('other'));
        $this->assertSame(DOKU_BASE . 'lib/tpl/missing/', tpl_basedir());
        $this->assertSame(DOKU_BASE . 'lib/tpl/other/', tpl_basedir('other'));
    }

    public function testLocaleFilesOfTheTemplate(): void
    {
        global $conf;
        $conf['lang'] = 'cs';
        $dir = DOKU_INC . 'lib/tpl/dokuwiki/lang/';

        $this->assertSame($dir . 'en/missing.txt', tpl_localeFN('missing'), 'English is the last choice');

        $own = DOKU_CONF . 'template_lang/dokuwiki/cs/tpltest.txt';
        io_saveFile($own, 'Own **text**');
        try {
            $this->assertSame($own, tpl_localeFN('tpltest'));
            $this->assertStringContainsString('<strong>text</strong>', (string)tpl_locale_xhtml('tpltest'));
        } finally {
            unlink($own);
        }
    }

    // the texts are kept in a static variable
    #[RunInSeparateProcess]
    public function testTextsOfTheTemplate(): void
    {
        global $conf, $config_cascade;
        $conf['lang'] = 'cs';
        $dir = io_mktmpdir() . '/';
        foreach (['en' => 'one', 'cs' => 'jedna'] as $code => $text) {
            $lines = "\$lang['tpltest_$code'] = '$text';\n\$lang['tpltest'] = '$text';\n";
            io_saveFile("{$dir}dokuwiki/$code/lang.php", "<?php\n$lines");
        }
        $config_cascade['lang']['template'] = [$dir];

        $this->assertSame('jedna', tpl_getLang('tpltest'));
        $this->assertSame('one', tpl_getLang('tpltest_en'));
        $this->assertSame('', tpl_getLang('tpltest_missing'));
    }

    public function testContentPassesTheEvents(): void
    {
        global $EVENT_HANDLER, $INFO;
        $EVENT_HANDLER->register_hook('TPL_ACT_RENDER', 'BEFORE', null, function (Event $event): void {
            $this->assertSame('show', $event->data);
            echo 'own content';
            $event->preventDefault();
        });
        $EVENT_HANDLER->register_hook('TPL_CONTENT_DISPLAY', 'BEFORE', null, function (Event $event): void {
            $event->data = strtoupper((string)$event->data); // @phpstan-ignore cast.string
        });

        $this->assertSame('OWN CONTENT', $this->capture(function (): void {
            $this->assertTrue(tpl_content(false));
        }));
        $this->assertFalse($INFO['prependTOC']);
    }

    // the router is a singleton
    #[RunInSeparateProcess]
    public function testContentOfTheAction(): void
    {
        global $ID, $INFO;
        saveWikiText($ID, 'Some **text**', 'created');
        $INFO = pageinfo() + ['prependTOC' => true];
        ActionRouter::getInstance(true);

        $html = $this->capture(function (): void {
            $this->assertTrue(tpl_content_core());
        });

        $this->assertStringContainsString('Some <strong>text</strong>', $html);
    }

    public function testTocOfThePage(): void
    {
        global $conf, $ID, $REV, $TOC;
        $conf['tocminheads'] = 2;
        saveWikiText($ID, "====== First ======\n\n===== Second =====\n\ntext", 'created');

        $toc = tpl_toc(true);
        $this->assertStringContainsString('<a href="#second">Second</a>', $toc);
        $this->assertSame($toc, $this->capture(fn() => tpl_toc()));

        $REV = 5;
        $this->assertSame('', tpl_toc(true), 'old revision');

        $TOC = [html_mktocitem('own', 'Own', 1)];
        $this->assertStringContainsString('<a href="#own">Own</a>', tpl_toc(true), 'prepared table of contents');
    }

    public function testTocNeedsEnoughHeadings(): void
    {
        global $conf, $ID;
        $conf['tocminheads'] = 3;
        saveWikiText($ID, "====== First ======\n\n===== Second =====\n\ntext", 'created');

        $this->assertSame('', tpl_toc(true));
    }

    public function testAdminWithoutPlugin(): void
    {
        global $INFO, $INPUT, $USERINFO;
        $INFO['prependTOC'] = true;
        $USERINFO = ['name' => 'Admin', 'grps' => ['admin']];
        $INPUT->set('page', 'nosuchplugin');

        $this->assertStringContainsString('<div class="ui-admin">', $this->capture(fn() => tpl_admin()));
    }

    // plugin_getRequestAdminPlugin() keeps the loaded plugin in a static variable
    #[RunInSeparateProcess]
    public function testAdminPluginWithItsToc(): void
    {
        global $ACT, $conf, $INFO, $INPUT, $TOC;
        $conf['useacl'] = 0;
        $ACT = 'admin';
        $INFO['prependTOC'] = true;
        $INFO['isadmin'] = true;
        $INPUT->set('page', 'config');
        $plugin = plugin_load('admin', 'config');
        $this->assertInstanceOf(AdminPlugin::class, $plugin);
        $plugin->handle();

        $html = $this->capture(fn() => tpl_admin());

        $this->assertStringContainsString('id="dw__toc"', $html);
        $this->assertStringContainsString('id="dw__configform"', $html);
        $this->assertNotEmpty($TOC);
    }

    /**
     * The head of the page as an array
     *
     * @return array<string, array<array<string, string>>>
     */
    private function head(bool $alt = true): array
    {
        global $EVENT_HANDLER;
        $head = [];
        $hook = function (Event $event) use (&$head): void {
            /** @var array<string, array<array<string, string>>> $data */
            $data = $event->data;
            $head = $data;
            $event->preventDefault();
        };
        $EVENT_HANDLER->register_hook('TPL_METAHEADER_OUTPUT', 'BEFORE', null, $hook);
        tpl_metaheaders($alt);
        return $head;
    }

    public function testHeadOfAPage(): void
    {
        global $conf, $INFO;
        $conf['useacl'] = 1;
        $conf['userewrite'] = 0;
        $conf['indexdelay'] = 0;
        $conf['defer_js'] = 1;
        $_SERVER['REMOTE_USER'] = 'jane';
        $INFO['meta']['subject'] = ['tag1', 'tag2'];

        $head = $this->head();

        $links = array_column($head['link'], 'href', 'rel');
        $this->assertSame(wl('tpl:page', 'do=edit', false, '&'), $links['edit']);
        $this->assertSame(wl('tpl:page', '', true, '&'), $links['canonical']);
        $this->assertSame(exportlink('tpl:page', 'raw', '', false, '&'), $links['alternate'], 'the last one');
        $meta = array_column($head['meta'], 'content', 'name');
        $this->assertSame('index,follow', $meta['robots']);
        $this->assertSame('tag1,tag2', $meta['keywords']);
        $this->assertStringStartsWith("var NS='tpl';var SIG=", $head['script'][0]['_data']);
        $last = $head['script'][count($head['script']) - 1];
        $this->assertSame('defer', $last['defer']);
        $this->assertStringStartsWith(DOKU_BASE . 'lib/exe/js.php?t=dokuwiki&tseed=', $last['src']);
    }

    /**
     * @return array<string, array{string, array<string, mixed>, string}>
     */
    public static function robotsProvider(): array
    {
        return [
            'missing page' => ['show', ['exists' => false], 'noindex,follow'],
            'changed recently' => ['show', ['lastmod' => PHP_INT_MAX], 'noindex,nofollow'],
            'other action' => ['edit', [], 'noindex,nofollow'],
        ];
    }

    /**
     * @param array<string, mixed> $info
     */
    // the page with the details of an image defines a constant that changes the result
    #[DataProvider('robotsProvider')]
    #[RunInSeparateProcess]
    public function testRobots(string $act, array $info, string $expected): void
    {
        global $ACT, $INFO;
        $ACT = $act;
        $INFO = array_merge($INFO, $info);

        $meta = array_column($this->head()['meta'], 'content', 'name');

        $this->assertSame($expected, $meta['robots']);
        $this->assertSame($act === 'show' ? 'tpl,page' : null, $meta['keywords'] ?? null);
    }

    public function testHeadOfTheStartPageAndTheSearch(): void
    {
        global $ACT, $conf, $ID, $QUERY;
        $ID = $conf['start'];
        $links = array_column($this->head(false)['link'], 'href', 'rel');
        $this->assertSame(constant('DOKU_URL'), $links['canonical']);
        $this->assertArrayNotHasKey('alternate', $links);

        $ACT = 'search';
        $QUERY = 'words';
        $addresses = array_column($this->head()['link'], 'href');
        $this->assertContains(DOKU_BASE . 'feed.php?mode=search&q=words', $addresses);
    }

    public function testHeadTagsWithNonce(): void
    {
        $tags = ['link' => [['rel' => 'a"b'], []], 'script' => [['_data' => 'x()'], ['src' => 'y.js', '_data' => '']]];
        $expected = '<link rel="a&quot;b"/>' . "\n"
            . '<script >x()</script>' . "\n" . '<script src="y.js">' . '</script>' . "\n";
        $this->assertSame($expected, $this->capture(fn() => _tpl_metaheaders_action($tags)));
        $this->assertSame('<script>x()</script>', tpl_inlineScript('x()', true));

        putenv('NONCE=abc');
        try {
            $this->assertStringContainsString(
                '<script nonce="abc">x()</script>',
                $this->capture(fn() => _tpl_metaheaders_action($tags))
            );
            $this->assertSame('<script nonce="abc">x()</script>', $this->capture(fn() => tpl_inlineScript('x()')));
        } finally {
            putenv('NONCE');
        }
    }

    public function testLinks(): void
    {
        $this->assertSame('<a href="u"  class="c">n</a>', tpl_link('u', 'n', 'class="c"', true));
        $this->assertSame('<a href="u" >n</a>', $this->capture(fn() => tpl_link('u', 'n')));
        $link = '<bdi>' . html_wikilink('a:b', 'Name') . '</bdi>';
        $this->assertSame($link, tpl_pagelink('a:b', 'Name', true));
        $this->assertSame($link, $this->capture(fn() => tpl_pagelink('a:b', 'Name')));
    }

    public function testParentOfTheRootStartPage(): void
    {
        global $conf;
        saveWikiText($conf['start'], 'text', 'created');
        $this->assertFalse(tpl_getparent($conf['start']));
        unlink(wikiFN($conf['start']));
    }

    public function testSearchForm(): void
    {
        global $ACT, $QUERY;
        $ACT = 'search';
        $QUERY = 'my "words"';

        $html = $this->capture(fn() => tpl_searchform(true, false));
        $this->assertStringContainsString('value="my &quot;words&quot;"', $html);
        $this->assertStringContainsString('name="id" value="tpl:page"', $html);
        $this->assertStringContainsString('autocomplete="off"', $html);
        $this->assertStringContainsString('id="qsearch__out"', $html);

        $ACT = 'show';
        $html = $this->capture(fn() => tpl_searchform(false));
        $this->assertStringNotContainsString('words', $html);
        $this->assertStringContainsString('autocomplete="on"', $html);
        $this->assertStringNotContainsString('id="qsearch__out"', $html);
    }

    public function testBreadcrumbsTurnedOff(): void
    {
        global $conf;
        $conf['breadcrumbs'] = 0;
        $this->assertFalse(tpl_breadcrumbs());
    }

    // breadcrumbs() keeps its result in a static variable
    #[RunInSeparateProcess]
    public function testBreadcrumbs(): void
    {
        global $conf, $INFO, $lang;
        $INFO['perm'] = AUTH_READ;
        $_SESSION[DOKU_COOKIE] = ['bc' => ['a:b' => 'First <b>', 'c' => 'Second']];
        $conf['breadcrumbs'] = 5;
        $separator = ' <span class="bcsep">•</span> ';
        $html = '<span class="bchead">' . $lang['breadcrumb'] . '</span>' . $separator . '<bdi><a href="' . wl('a:b')
            . '"  class="breadcrumbs" title="a:b">First &lt;b&gt;</a></bdi>' . $separator
            . '<span class="curid"><bdi><a href="' . wl('c')
            . '"  class="breadcrumbs" title="c">Second</a></bdi></span>';

        $this->assertSame($html, tpl_breadcrumbs(null, true));
        $this->assertSame($html, $this->capture(fn() => tpl_breadcrumbs()));
        $this->assertStringContainsString('<span class="bcsep">/</span>', (string)tpl_breadcrumbs('/', true));
    }

    public function testPageInfo(): void
    {
        global $AUTH_ACL, $conf, $INFO, $lang;
        $conf['fullpath'] = 0;
        $INFO = array_merge($INFO, [
            'filepath' => $conf['datadir'] . '/tpl/page.txt', 'editor' => 'jane', 'locked' => 'john',
        ]);
        $time = '<time datetime="' . date('Y-m-d\TH:i:sO', 1_700_000_000) . '">' . dformat(1_700_000_000) . '</time>';

        $html = '<bdi>tpl/page.txt</bdi> · ' . $lang['lastmod'] . ' ' . $time . ' ' . $lang['by']
            . ' <bdi>jane</bdi> · ' . $lang['lockedby'] . ' <bdi>john</bdi>';
        $this->assertSame($html, tpl_pageinfo(true));
        $this->assertSame($html, $this->capture(fn() => tpl_pageinfo()));

        $INFO = array_merge($INFO, [
            'rev' => 5, 'filepath' => $conf['olddir'] . '/tpl/page.5.txt', 'editor' => '', 'locked' => false,
        ]);
        $this->assertSame(
            '<bdi>tpl/page.5.txt</bdi> · ' . $lang['lastmod'] . ' ' . $time . ' (' . $lang['external_edit'] . ')',
            tpl_pageinfo(true)
        );

        $conf['useacl'] = 1;
        $AUTH_ACL = ["*\t@ALL\t0"];
        $this->assertFalse(tpl_pageinfo(true), 'no permission');
    }

    public function testPageInfoOfAMissingPage(): void
    {
        global $INFO;
        $INFO = array_merge($INFO, ['exists' => false, 'filepath' => '/a.txt']);
        $this->assertFalse(tpl_pageinfo(true));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function titleProvider(): array
    {
        return [
            'editing' => ['edit', '✎ tpl:page'],
            'preview' => ['preview', '✎ tpl:page'],
            'backlinks' => ['backlink', 'tpl:page - Backlinks'],
            'login' => ['login', 'Log In'],
        ];
    }

    #[DataProvider('titleProvider')]
    public function testPageTitle(string $act, string $expected): void
    {
        global $ACT;
        $ACT = $act;

        $this->assertSame($expected, tpl_pagetitle(null, true));
        $this->assertSame($expected, $this->capture(fn() => tpl_pagetitle()));
    }

    public function testPageTitleFromTheHeading(): void
    {
        global $conf;
        $conf['useheading'] = 1;
        saveWikiText('tpl:titled', '====== A & B ======', 'created');

        $this->assertSame('A &amp; B', tpl_pagetitle('tpl:titled', true));
    }

    public function testClasses(): void
    {
        global $conf, $ID, $INFO;
        $this->assertSame('dokuwiki mode_show tpl_dokuwiki   ', tpl_classes());

        $_SERVER['REMOTE_USER'] = 'jane';
        $ID = $conf['start'];
        $INFO['exists'] = false;
        $this->assertSame('dokuwiki mode_show tpl_dokuwiki loggedIn notFound home', tpl_classes());
    }

    public function testIndexerImage(): void
    {
        $this->assertMatchesRegularExpression(
            '#^<img src="' . DOKU_BASE . 'lib/exe/taskrunner\.php\?id=tpl%3Apage&amp;\d+" '
                . 'width="2" height="1" alt="" />$#',
            $this->capture(fn() => tpl_indexerWebBug())
        );
    }
}
