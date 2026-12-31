<?php

namespace dokuwiki\test\Css;

use dokuwiki\Cache\Cache;
use dokuwiki\Css\StyleSheet;
use dokuwiki\Extension\Event;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

/**
 * The bundled LESS compiler still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class StyleSheetTest extends DokuWikiTest
{
    private const IMAGE = 'lib/images/blank.gif';

    private string $dir;

    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        $conf['gzip_output'] = 0;
        $conf['compress'] = 1;
        $conf['cssdatauri'] = 0;

        $this->dir = self::getTmpDir() . '/stylesheet';
        mkdir($this->dir, 0700);
    }

    protected function tearDown(): void
    {
        global $conf;
        \TestUtils::rdelete($this->dir);
        \TestUtils::rdelete($conf['cachedir']);
        mkdir($conf['cachedir'], 0700);
        parent::tearDown();
    }

    /**
     * @param array<string, string> $request
     */
    private function getCss(array $request = []): string
    {
        global $INPUT;
        foreach ($request as $name => $value) {
            $INPUT->set($name, $value);
        }

        ob_start();
        StyleSheet::fromRequest()->out();
        return (string)ob_get_clean();
    }

    private function userStyle(string $css, string $mediaType = 'screen'): void
    {
        global $config_cascade;
        $file = "$this->dir/$mediaType.css";
        file_put_contents($file, $css);
        $config_cascade['userstyle'][$mediaType] = [$file];
    }

    /**
     * @return list<string>
     */
    private function cacheFiles(): array
    {
        global $conf;
        return glob($conf['cachedir'] . '/*/*.css') ?: [];
    }

    /**
     * Only the list of the files, a build with all of them takes much longer
     *
     * @param array<string, string> $request
     * @return array<string, array<string, string>> web locations by file for each media type
     */
    private function getFiles(array $request = []): array
    {
        global $EVENT_HANDLER;
        $files = [];
        $EVENT_HANDLER->register_hook(
            'CSS_STYLES_INCLUDED',
            'BEFORE',
            null,
            static function (Event $event) use (&$files): void {
                /** @var array{mediatype: string, files: array<string, string>} $data */
                $data = $event->data;
                $files[$data['mediatype']] = $data['files'];
                $event->preventDefault();
            }
        );
        $this->getCss($request);
        unset($files['DW_DEFAULT']);
        return $files;
    }

    public function testPluginStyles(): void
    {
        $files = $this->getFiles();
        $path = DOKU_PLUGIN . 'acl/';
        $location = DOKU_BASE . 'lib/plugins/acl/';

        $this->assertSame(['screen', 'all', 'print', 'speech'], array_keys($files));
        foreach ($files as $mediaType => $locations) {
            $names = [$mediaType];
            if ($mediaType === 'screen') {
                $names[] = 'style';
            }
            $expected = [];
            foreach ($names as $name) {
                $expected["$path$name.css"] = $location;
                $expected["$path$name.less"] = $location;
            }
            $this->assertSame(
                $expected,
                array_filter($locations, static fn($file) => str_starts_with($file, $path), ARRAY_FILTER_USE_KEY)
            );
        }
        $this->assertArrayHasKey(DOKU_PLUGIN . 'usermanager/style.css', $files['screen']);
    }

    public function testTemplateStyles(): void
    {
        $files = $this->getFiles();
        $template = DOKU_INC . 'lib/tpl/dokuwiki/css/';
        $location = DOKU_BASE . 'lib/tpl/dokuwiki/';

        $this->assertSame($location, $files['screen'][$template . 'design.less']);
        $this->assertSame($location, $files['all'][$template . 'mobile.less']);
        $this->assertSame($location, $files['print'][$template . 'print.css']);
        $this->assertArrayNotHasKey($template . 'print.css', $files['screen']);
    }

    public function testJQueryThemeIsForScreensOnly(): void
    {
        $theme = DOKU_INC . 'lib/scripts/jquery/jquery-ui-theme/smoothness.css';

        $this->assertSame(
            ['screen'],
            array_keys(array_filter($this->getFiles(), static fn($files) => isset($files[$theme])))
        );
    }

    public function testStylesAreInOrder(): void
    {
        $this->userStyle('.fromuser { color: red; }');
        $files = array_keys($this->getFiles()['screen']);

        $this->assertSame(DOKU_INC . 'lib/styles/screen.css', $files[0]);
        $this->assertSame("$this->dir/screen.css", end($files));
        $this->assertLessThan(
            array_search(DOKU_INC . 'lib/tpl/dokuwiki/css/design.less', $files, true),
            array_search(DOKU_PLUGIN . 'acl/style.css', $files, true),
            'templates override plugins'
        );
    }

    public function testStripsSourceMaps(): void
    {
        global $conf;
        $conf['compress'] = 0;
        $this->userStyle(".fromuser { color: red; }\n/*# sourceMappingURL=user.css.map */");

        $this->assertStringNotContainsString('sourceMappingURL', $this->getCss());
    }

    public function testContainsAllKindsOfStyles(): void
    {
        $this->userStyle('.fromuser { color: __link__; }');
        $css = $this->getCss();

        $this->assertStringContainsString('@media screen{a.interwiki{', $css);
        $this->assertStringContainsString('a.iw_doku{background-image:url(' . DOKU_BASE . 'lib/images/', $css);
        $this->assertStringContainsString('.mf_pdf{', $css);
        $this->assertStringContainsString('.ui-widget', $css);
        $this->assertStringContainsString('@media print{', $css);
        $this->assertMatchesRegularExpression('/\.fromuser\{color:#[0-9a-f]+;\}/', $css);
        $this->assertStringNotContainsString('XXXXXXXXX', $css);
    }

    public function testIsCached(): void
    {
        $css = $this->getCss();

        $files = $this->cacheFiles();
        $this->assertCount(1, $files);
        $this->assertStringEqualsFile($files[0], $css);
    }

    public function testFeed(): void
    {
        $this->userStyle('.screenonly { color: red; }');
        $this->userStyle('.feedonly { color: red; }', 'feed');
        $css = $this->getCss(['s' => 'feed']);

        $this->assertStringContainsString('.feedonly', $css);
        $this->assertStringNotContainsString('.screenonly', $css);
    }

    public function testUncompressed(): void
    {
        global $conf;
        $conf['compress'] = 0;
        $this->userStyle("/* my comment */\n.fromuser { color: red; }");
        $css = $this->getCss();

        $this->assertStringContainsString('/* my comment */', $css);
        $this->assertStringContainsString("/* XXXXXXXXX /lib/styles/screen.css XXXXXXXXX */", $css);
    }

    /**
     * @param int $limit cssdatauri in relation to the size of the image
     */
    private function getCssWithImages(int $limit): string
    {
        global $conf;
        $conf['cssdatauri'] = (int)filesize(DOKU_INC . self::IMAGE) + $limit;
        $this->userStyle('.image { background: url(' . self::IMAGE . '); } .missing { background: url(nope.gif); }');
        return $this->getCss();
    }

    public function testEmbedsSmallImages(): void
    {
        $css = $this->getCssWithImages(1);

        $data = base64_encode((string)file_get_contents(DOKU_INC . self::IMAGE));
        $this->assertStringContainsString(".image{background:url(data:image/gif;base64,$data)", $css);
        $this->assertStringContainsString('.missing{background:url(' . DOKU_BASE . 'nope.gif)', $css);
    }

    public function testLinksBiggerImages(): void
    {
        $css = $this->getCssWithImages(0);

        $this->assertStringContainsString('.image{background:url(' . DOKU_BASE . self::IMAGE . ')', $css);
    }

    public function testShowsAndDoesNotCacheErrors(): void
    {
        $this->userStyle('.broken { color: @nope; }');
        $css = $this->getCss();

        $this->assertStringStartsWith('.dokuwiki:before {', $css);
        $this->assertStringContainsString('variable @nope is undefined', $css);
        $this->assertSame([], $this->cacheFiles());
    }

    public function testPluginsChangeStyles(): void
    {
        global $EVENT_HANDLER;
        $added = $this->dir . '/added.css';
        file_put_contents($added, '.added { background: url(image.png); }');
        $EVENT_HANDLER->register_hook(
            'CSS_STYLES_INCLUDED',
            'BEFORE',
            null,
            function (Event $event) use ($added): void {
                $this->assertIsArray($event->data);
                if ($event->data['mediatype'] === 'screen') {
                    $event->data['files'] = [$added => '/web/'];
                } else {
                    $event->preventDefault();
                }
            }
        );

        $this->assertSame('@media screen{.added{background:url(/web/image.png);}}', $this->getCss());
    }

    public function testCacheDependsOnFiles(): void
    {
        global $EVENT_HANDLER;
        global $conf;
        $dependencies = [];
        $EVENT_HANDLER->register_hook(
            'CSS_CACHE_USE',
            'BEFORE',
            null,
            function (Event $event) use (&$dependencies): void {
                $this->assertInstanceOf(Cache::class, $event->data);
                $dependencies = array_map(\TestUtils::w2u(...), $event->data->depends['files']);
            }
        );
        $this->userStyle('.fromuser { color: red; }');
        $conf['template'] = 'other';
        $this->getCss(['t' => '../dokuwiki']);

        $this->assertContains($this->dir . '/screen.css', $dependencies);
        $this->assertContains(DOKU_INC . 'lib/tpl/dokuwiki/style.ini', $dependencies);
        $this->assertNotContains(DOKU_INC . 'lib/tpl/other/style.ini', $dependencies);
        $this->assertContains(DOKU_INC . 'inc/Css/StyleSheet.php', $dependencies);
        $this->assertContains(DOKU_INC . 'inc/Css/Compressor.php', $dependencies);
        $this->assertNotContains('preview.ini', array_map(basename(...), $dependencies));
    }

    public function testPreviewHasItsOwnCache(): void
    {
        $this->getCss();
        $this->getCss(['preview' => '1']);

        $this->assertCount(2, $this->cacheFiles());
    }
}
