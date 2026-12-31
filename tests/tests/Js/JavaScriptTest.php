<?php

namespace dokuwiki\test\Js;

use dokuwiki\Cache\Cache;
use dokuwiki\Extension\Event;
use dokuwiki\Js\JavaScript;
use DokuWikiTest;

class JavaScriptTest extends DokuWikiTest
{
    /** @var string[] */
    protected $pluginsEnabled = ['extension', 'safefnrecode'];

    private string $dir;

    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        global $config_cascade;
        $conf['gzip_output'] = 0;
        $conf['compress'] = 1;
        $conf['allowdebug'] = 0;

        $this->dir = self::getTmpDir() . '/javascript';
        mkdir($this->dir, 0700);
        $config_cascade['userscript']['default'] = [];
    }

    protected function tearDown(): void
    {
        global $conf;
        \TestUtils::rdelete($this->dir);
        \TestUtils::rdelete($conf['cachedir']);
        mkdir($conf['cachedir'], 0700);
        parent::tearDown();
    }

    private function getJs(): string
    {
        ob_start();
        JavaScript::fromRequest()->out();
        return (string)ob_get_clean();
    }

    /**
     * Only the user scripts, a build with all the scripts of the core takes much longer
     */
    private function getUserJs(): string
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('JS_SCRIPT_LIST', 'BEFORE', null, function (Event $event): void {
            $this->assertIsArray($event->data);
            $event->data = preg_grep('/^' . preg_quote($this->dir, '/') . '/', $event->data);
        });
        return $this->getJs();
    }

    private function script(string $name, string $js): string
    {
        $file = "$this->dir/$name";
        file_put_contents($file, $js);
        return $file;
    }

    private function userScript(string $js, string $name = 'user.js'): void
    {
        global $config_cascade;
        $config_cascade['userscript']['default'][] = $this->script($name, $js);
    }

    /**
     * @return array<mixed>
     */
    private function strings(string $js): array
    {
        $json = preg_replace('/^.*LANG=(\{.*?\});var toolbar=.*$/s', '$1', $js);
        $strings = json_decode((string)$json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($strings);
        return $strings;
    }

    /**
     * @param array<string, string> $strings
     */
    private function languageFile(string $directory, array $strings): void
    {
        io_mkdir_p("$this->dir/$directory");
        $code = '<?php $lang["js"] = array_merge($lang["js"] ?? [], ' . var_export($strings, true) . ');';
        file_put_contents("$this->dir/$directory/lang.php", $code);
    }

    public function testScriptList(): void
    {
        global $EVENT_HANDLER;
        $files = [];
        $EVENT_HANDLER->register_hook(
            'JS_SCRIPT_LIST',
            'BEFORE',
            null,
            static function (Event $event) use (&$files): void {
                /** @var string[] $data */
                $data = $event->data;
                $files = $data;
                $event->data = [];
            }
        );
        $this->userScript('user();', 'a.js');
        $this->userScript('user();', 'b.js');
        $this->getJs();

        $core = array_filter($files, static fn($file) => str_starts_with($file, DOKU_INC . 'lib/scripts/'));
        $this->assertSame([], array_filter($core, static fn($file) => !file_exists($file)));
        $this->assertContains(DOKU_INC . 'lib/scripts/jquery/jquery.cookie.js', $core);
        $this->assertContains(DOKU_INC . 'inc/lang/en/jquery.ui.datepicker.js', $files);
        $this->assertSame(
            [
                DOKU_INC . 'lib/tpl/dokuwiki/script.js',
                ...array_map(static fn($plugin) => DOKU_PLUGIN . "$plugin/script.js", plugin_list()),
                "$this->dir/a.js",
                "$this->dir/b.js",
            ],
            array_slice($files, count($core) + 1)
        );
        $this->assertContains(DOKU_PLUGIN . 'extension/script.js', $files);
        $this->assertContains(DOKU_PLUGIN . 'safefnrecode/script.js', $files);
    }

    public function testCacheDependsOnFiles(): void
    {
        global $EVENT_HANDLER;
        $dependencies = [];
        $EVENT_HANDLER->register_hook(
            'JS_CACHE_USE',
            'BEFORE',
            null,
            function (Event $event) use (&$dependencies): void {
                $this->assertInstanceOf(Cache::class, $event->data);
                $dependencies = $event->data->depends['files'];
            }
        );
        $this->userScript('user();');
        $this->getUserJs();

        $this->assertSame(
            ["$this->dir/user.js", ...getConfigFiles('main'), DOKU_INC . 'inc/Js/JavaScript.php'],
            array_map(\TestUtils::w2u(...), $dependencies)
        );
    }

    public function testContainsAllKindsOfScripts(): void
    {
        global $conf;
        $this->userScript('window.fromUser = 1;');
        $js = $this->getJs();

        $this->assertStringContainsString("var DOKU_BASE='" . DOKU_BASE . "'", $js);
        $this->assertStringContainsString("var DOKU_TPL='" . tpl_basedir($conf['template']) . "'", $js);
        $this->assertStringContainsString('var toolbar=', $js);
        $this->assertStringContainsString('var dw_locktimer=', $js);
        $this->assertStringContainsString('window.fromUser=1;', $js);
        $this->assertStringNotContainsString('XXXXXXXXXX', $js);
        $this->assertStringEndsWith("\n", $js);
    }

    public function testIsCached(): void
    {
        global $conf;
        $js = $this->getUserJs();

        $files = glob($conf['cachedir'] . '/*/*.js') ?: [];
        $this->assertCount(1, $files);
        $this->assertStringEqualsFile($files[0], $js);
    }

    public function testTemplateFromRequest(): void
    {
        global $INPUT;
        $INPUT->set('t', '../other');

        $this->assertStringContainsString("var DOKU_TPL='" . tpl_basedir('other') . "'", $this->getUserJs());
    }

    public function testCookieParameters(): void
    {
        global $conf;
        $conf['cookiedir'] = '/wiki/';

        $this->assertStringContainsString('{"path":"\/wiki\/","secure":false}', $this->getUserJs());
    }

    public function testUncompressed(): void
    {
        global $conf;
        $conf['compress'] = 0;
        $this->userScript("// my comment\nvar a  =  1;\n//# sourceMappingURL=user.js.map\n");
        $js = $this->getUserJs();

        $this->assertStringContainsString("// my comment\nvar a  =  1;", $js);
        $this->assertStringContainsString("/* XXXXXXXXXX begin of $this->dir/user.js XXXXXXXXXX */", $js);
        $this->assertStringNotContainsString('sourceMappingURL', $js);
    }

    public function testMinifiedFileIsNotCompressedAgain(): void
    {
        $this->userScript('var a  =  1;', 'user.min.js');
        $this->userScript('var b  =  2;');
        $js = $this->getUserJs();

        $this->assertStringContainsString('var a  =  1;', $js);
        $this->assertStringContainsString('var b=2;', $js);
    }

    public function testBrokenScriptIsReported(): void
    {
        $this->userScript('/* BEGIN NOCOMPRESS */');

        $this->assertMatchesRegularExpression('/\nconsole\.error\(".*NOCOMPRESS.*"\);\n\n$/', $this->getUserJs());
    }

    public function testDebugCatchesErrors(): void
    {
        global $conf;
        $conf['allowdebug'] = 1;
        $conf['compress'] = 0;
        $this->userScript('fail();');

        $this->assertMatchesRegularExpression(
            '#try \{\nfail\(\);\n\n\} catch \(e\) \{\n   logError\(e, \'[^\']+/user\.js\'\);\n\}#',
            $this->getUserJs()
        );
    }

    public function testDebugLeavesCoreScripts(): void
    {
        global $conf;
        global $EVENT_HANDLER;
        $conf['allowdebug'] = 1;
        $conf['compress'] = 0;
        $EVENT_HANDLER->register_hook('JS_SCRIPT_LIST', 'BEFORE', null, static function (Event $event): void {
            $event->data = [DOKU_INC . 'lib/scripts/delay.js'];
        });
        $js = $this->getJs();

        $this->assertStringContainsString('begin of lib/scripts/delay.js', $js);
        $this->assertStringNotContainsString('catch (e)', $js);
    }

    public function testLockTimer(): void
    {
        global $conf;
        $conf['locktime'] = 900;
        $conf['usedraft'] = 1;

        $this->assertStringContainsString('dw_locktimer.init(840,1);', $this->getUserJs());
    }

    public function testNoLockTimer(): void
    {
        global $conf;
        $conf['locktime'] = 0;

        $this->assertStringNotContainsString('dw_locktimer.init', $this->getUserJs());
    }

    public function testInclude(): void
    {
        $this->script('part.js', 'part();');
        $this->script('lib.min.js', 'lib( 1 );');
        $this->userScript(
            "/* DOKUWIKI:include part.js */\n/* DOKUWIKI:include part.js */\n/* DOKUWIKI:include lib.min.js */\n" .
            "/* DOKUWIKI:include missing.js */\nend();"
        );
        $js = $this->getUserJs();

        $this->assertSame(2, substr_count($js, 'part();'));
        $this->assertStringContainsString('lib( 1 );', $js);
        $this->assertStringContainsString('end();', $js);
    }

    public function testIncludeAbsolutePath(): void
    {
        if (isWindows()) {
            $this->markTestSkipped('paths with a drive letter are not supported');
        }
        $this->userScript('/* DOKUWIKI:include ' . $this->script('absolute.js', 'absolute();') . ' */');

        $this->assertStringContainsString('absolute();', $this->getUserJs());
    }

    public function testIncludeOnce(): void
    {
        $this->script('part.js', 'part();');
        $this->userScript('/* DOKUWIKI:include_once part.js */', 'a.js');
        $this->userScript('/* DOKUWIKI:include_once part.js */', 'b.js');

        $this->assertSame(1, substr_count($this->getUserJs(), 'part();'));
    }

    public function testPluginStrings(): void
    {
        global $conf;
        global $config_cascade;
        $conf['lang'] = 'cs';
        $config_cascade['lang']['plugin'] = ["$this->dir/"];
        $this->languageFile('extension/en', ['fromtest' => 'English', 'onlyenglish' => 'English']);
        $this->languageFile('extension/cs', ['fromtest' => 'Czech']);
        $plugins = $this->strings($this->getUserJs())['plugins'];

        $this->assertIsArray($plugins);
        $this->assertIsArray($plugins['extension']);
        $this->assertSame('Czech', $plugins['extension']['fromtest']);
        $this->assertSame('English', $plugins['extension']['onlyenglish']);
        $this->assertArrayHasKey('reallydel', $plugins['extension']);
        $this->assertArrayNotHasKey('safefnrecode', $plugins);
    }

    public function testNoTemplateStrings(): void
    {
        $this->assertArrayNotHasKey('template', $this->strings($this->getUserJs()));
    }

    public function testTemplateStrings(): void
    {
        global $conf;
        global $config_cascade;
        $conf['lang'] = 'cs';
        $config_cascade['lang']['template'] = ["$this->dir/"];
        $this->languageFile($conf['template'] . '/en', ['fromtest' => 'English', 'onlyenglish' => 'English']);
        $this->languageFile($conf['template'] . '/cs', ['fromtest' => 'Czech']);

        $this->assertSame(
            [$conf['template'] => ['fromtest' => 'Czech', 'onlyenglish' => 'English']],
            $this->strings($this->getUserJs())['template']
        );
    }
}
