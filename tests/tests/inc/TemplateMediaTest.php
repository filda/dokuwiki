<?php

use dokuwiki\Extension\Event;
use dokuwiki\test\mock\AuthRecordingPlugin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * Functions of inc/template.php for images, the media manager, the license and files of the template
 */
class TemplateMediaTest extends DokuWikiTest
{
    private const JPEG = 'wiki:exif-orient-6.jpg';

    public function setUp(): void
    {
        parent::setUp();
        global $auth, $AUTH, $conf, $DEL, $IMG, $imgMeta, $INUSE, $JUMPTO, $NS, $REV, $SRC;
        $auth = new AuthRecordingPlugin();
        $conf['userewrite'] = 0;
        $conf['mediarevisions'] = 1;
        $conf['template'] = 'dokuwiki';
        $IMG = self::JPEG;
        $SRC = mediaFN(self::JPEG);
        $imgMeta = null;
        $REV = '';
        $NS = 'wiki';
        $AUTH = AUTH_DELETE;
        $JUMPTO = '';
        $INUSE = null;
        $DEL = null;
    }

    protected function tearDown(): void
    {
        global $imgMeta;
        $imgMeta = null;
        parent::tearDown();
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

    public function testImageTags(): void
    {
        global $SRC;
        $this->assertSame('exif-orient-6.jpg', tpl_img_getTag('File.Name'));
        $this->assertSame('exif-orient-6.jpg', tpl_img_getTag(['Iptc.Missing', 'File.Name']));
        $this->assertSame('none', tpl_img_getTag('Iptc.Missing', 'none'));

        tpl_img_close();
        $this->assertSame('dokuwiki-128.png', tpl_img_getTag('File.Name', '', mediaFN('wiki:dokuwiki-128.png')));
        $this->assertSame('dokuwiki-128.png', tpl_img_getTag('File.Name'), 'the image stays open');

        $SRC = null;
        $this->assertSame('no image', tpl_img_getTag('File.Name', 'no image'));
    }

    public function testImageMetadata(): void
    {
        global $lang;
        $tags = array_column(tpl_get_img_meta(), null, 'langkey');
        $this->assertSame(
            ['langkey' => 'img_fname', 'type' => 'text', 'value' => 'exif-orient-6.jpg'],
            $tags['img_fname']
        );
        $this->assertSame('date', $tags['img_date']['type']);

        $html = $this->capture(fn() => tpl_img_meta());
        $this->assertStringStartsWith('<dl><dt>', $html);
        $this->assertStringContainsString('<dt>' . $lang['img_fname'] . '</dt><dd>exif-orient-6.jpg</dd>', $html);
        $this->assertStringContainsString('<dd>' . dformat($tags['img_date']['value']) . '</dd>', $html);
    }

    public function testImage(): void
    {
        global $INPUT, $lang, $SRC;
        $INPUT->set('cache', 'nocache');
        $url = ml(self::JPEG, ['cache' => 'nocache', 'rev' => ''], true, '&');
        $small = ml(self::JPEG, ['cache' => 'nocache', 'rev' => '', 'w' => 10, 'h' => 15, 'fit' => 1], true, '&');

        $html = $this->capture(fn() => $this->assertTrue(tpl_img(10, 15, true, ['id' => 'own'])));
        $this->assertStringStartsWith('<a href="' . hsc($url) . '" title="' . $lang['mediaview'] . '"><img ', $html);
        $this->assertStringContainsString('id="own" width="10" height="7" class="img_detail"', $html);
        $this->assertStringContainsString('alt="exif-orient-6.jpg" title="exif-orient-6.jpg"', $html);
        $this->assertStringContainsString('src="' . hsc($small) . '"', $html);

        tpl_img_close();
        $SRC = null;
        $html = $this->capture(fn() => tpl_img(0, 0, false));
        $this->assertStringStartsWith('<img width="30" height="20" class="img_detail" alt="" src="', $html);
        $this->assertStringContainsString('src="' . hsc($url) . '"', $html);
    }

    /**
     * @return array<string, array{array<string, mixed>, string[]|null, string}>
     */
    public static function popupProvider(): array
    {
        return [
            'files' => [['do' => ['save' => '1']], null, 'id="h_:wiki:exif-orient-6.jpg"'],
            'pages that use the file' => [[], ['wiki:syntax'], 'class="mediaref_ref"'],
            'search' => [['do' => 'searchlist', 'q' => 'exif'], null, 'exif-orient-6.jpg'],
            'unknown action' => [['do' => '<b>'], null, 'Unknown action &lt;b&gt;'],
            'form for metadata' => [['edit' => '1'], null, 'Unknown action metaform'],
        ];
    }

    /**
     * @param array<string, mixed> $request
     * @param string[]|null $inUse
     */
    #[DataProvider('popupProvider')]
    public function testPopup(array $request, ?array $inUse, string $expected): void
    {
        global $INPUT, $INUSE, $MSG, $MSG_shown;
        $MSG = null;
        $MSG_shown = null;
        $INUSE = $inUse;
        foreach ($request as $key => $value) {
            $INPUT->set($key, $value);
        }

        $html = $this->capture(function (): void {
            tpl_mediaContent();
            html_msgarea();
        });
        $this->assertStringStartsWith('<div id="media__content">', $html);
        $this->assertStringContainsString($expected, $html);
    }

    public function testPopupPassesTheEvent(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook(
            'MEDIAMANAGER_CONTENT_OUTPUT',
            'BEFORE',
            null,
            function (Event $event): void {
                $this->assertSame(['do' => 'filelist'], $event->data);
                echo 'own content';
                $event->preventDefault();
            }
        );

        $this->assertSame('own content', $this->capture(fn() => tpl_mediaContent(true)));
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function filesProvider(): array
    {
        return [
            'default' => [[], 'media_files', 'exif-orient-6.jpg'],
            'unknown tab' => [['tab_files' => 'nope'], 'media_files', 'exif-orient-6.jpg'],
            'upload' => [['tab_files' => 'upload'], 'media_upload', 'id="mediamanager__uploader"'],
            'new version' => [['mediado' => 'update'], 'media_upload', 'id="mediamanager__uploader"'],
            'search' => [['tab_files' => 'search'], 'media_search', 'id="dw__mediasearch"'],
        ];
    }

    /**
     * @param array<string, string> $request
     */
    #[DataProvider('filesProvider')]
    public function testFilePanel(array $request, string $title, string $content): void
    {
        global $INPUT, $lang;
        foreach ($request as $key => $value) {
            $INPUT->set($key, $value);
        }

        $html = $this->capture(fn() => tpl_mediaFileList());

        $this->assertStringContainsString('<h3>' . sprintf($lang[$title], '<strong>wiki</strong>') . '</h3>', $html);
        $this->assertStringContainsString($content, $html);
    }

    private function details(string $image, int|string $rev): string
    {
        // @phpstan-ignore argument.type (documented as bool)
        return $this->capture(fn() => tpl_mediaFileDetails($image, $rev));
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function detailsProvider(): array
    {
        return [
            'default' => [[], 'media_view'],
            'edit' => [['tab_details' => 'edit'], 'media_edit'],
            'edit link' => [['edit' => '1'], 'media_edit'],
            'history' => [['tab_details' => 'history'], 'media_history'],
            'restored' => [['tab_details' => 'history', 'mediado' => 'restore'], 'media_view'],
        ];
    }

    /**
     * @param array<string, string> $request
     */
    #[DataProvider('detailsProvider')]
    public function testDetailPanel(array $request, string $title): void
    {
        global $INPUT, $lang;
        foreach ($request as $key => $value) {
            $INPUT->set($key, $value);
        }

        $html = $this->details(self::JPEG, 5);

        $link = '<strong><a href="' . ml(self::JPEG) . '" class="select mediafile mf_jpg" title="'
            . $lang['mediaview'] . '">' . self::JPEG . '</a></strong>';
        $this->assertStringContainsString('<h3>' . sprintf($lang[$title], $link) . '</h3>', $html);
    }

    public function testDetailPanelOfAnOldVersion(): void
    {
        global $lang;
        $old = mediaFN('tpl:old.png', 1_600_000_000);
        io_makeFileDir($old);
        copy(mediaFN('wiki:dokuwiki-128.png'), $old);
        $current = mediaFN('tpl:old.png');
        io_makeFileDir($current);
        copy($old, $current);

        $html = $this->details('tpl:old.png', 1_600_000_000);

        [$before] = explode('%s', $lang['media_viewold']);
        $this->assertStringContainsString('<h3>' . $before . '<strong><a href="', $html);
        $this->assertStringContainsString(dformat(1_600_000_000) . '</h3>', $html);
    }

    public function testNoDetails(): void
    {
        global $DEL;
        $this->assertSame('', $this->details('', ''));
        $this->assertSame('', $this->details('tpl:missing.png', ''));

        $DEL = self::JPEG;
        $this->assertSame('', $this->details(self::JPEG, ''));
    }

    public function testTree(): void
    {
        $html = $this->capture(fn() => tpl_mediaTree());
        $this->assertStringStartsWith('<div id="media__tree">', $html);
        $this->assertStringContainsString('ns=wiki', $html);
    }

    // mediamanager.php defines a constant
    #[RunInSeparateProcess]
    public function testFullScreen(): void
    {
        global $INPUT, $JUMPTO;
        $JUMPTO = null;
        $INPUT->set('ns', 'wiki');
        $INPUT->set('image', self::JPEG);

        $html = $this->capture(fn() => tpl_media());

        $this->assertStringContainsString('<div id="mediamanager__page">', $html);
        $this->assertStringContainsString('<div class="panelContent" id="media__tree">', $html);
        $this->assertStringContainsString('<strong>wiki</strong>', $html);
        $this->assertStringContainsString('>' . self::JPEG . '</a></strong>', $html);
    }

    public function testLicense(): void
    {
        global $conf, $lang, $license;
        $conf['license'] = 'cc-by';
        $conf['target']['extern'] = '_blank';
        $start = '<a href="' . $license['cc-by']['url'] . '" rel="license"';
        $image = $start . ' target="_blank"><img src="' . DOKU_BASE . license_img('badge') . '" alt="'
            . $license['cc-by']['name'] . '" /></a>';
        $text = $lang['license'] . ' <bdi>' . $start . ' class="urlextern" target="_blank">'
            . $license['cc-by']['name'] . '</a></bdi>';

        $this->assertSame('<div class="license">' . $image . ' ' . $text . '</div>', tpl_license('badge', false, true));
        $this->assertSame($image, $this->capture(fn() => tpl_license('badge', true, false, false)));
        $this->assertSame($text, tpl_license('', false, true, false));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function noLicenseProvider(): array
    {
        return ['none' => [''], 'broken' => ['broken']];
    }

    #[DataProvider('noLicenseProvider')]
    public function testNoLicense(string $name): void
    {
        global $conf, $license;
        $license['broken'] = 'text';
        $conf['license'] = $name;

        $this->assertSame('', tpl_license('badge', false, true));
    }

    public function testFileFromTheTemplateOrTheMedia(): void
    {
        $missing = ':tpl:missing.png';
        $info = [];
        $url = tpl_getMediaFile([$missing, ':wiki:dokuwiki-128.png'], false, $info);
        $this->assertSame(ml('wiki:dokuwiki-128.png'), $url);
        $this->assertSame([128, 128], array_slice((array)$info, 0, 2));

        $icon = 'images/favicon.ico';
        $this->assertSame(tpl_basedir() . $icon, tpl_getMediaFile([$missing, $icon]));
        $this->assertSame(constant('DOKU_URL') . 'lib/tpl/dokuwiki/' . $icon, tpl_getMediaFile([$icon], true));

        $this->assertSame(tpl_basedir() . 'missing.png', tpl_getMediaFile(['missing.png'], false, $info));
        $this->assertSame([1, 1], array_slice((array)$info, 0, 2), 'the empty image');
        $none = null;
        $this->assertFalse(tpl_getMediaFile(['missing.png'], false, $none, false));
    }

    public function testIcons(): void
    {
        $dir = tpl_basedir() . 'images/';
        $this->assertSame(
            '<link rel="shortcut icon" href="' . $dir . 'favicon.ico" />' . "\n"
                . '<link rel="apple-touch-icon" href="' . $dir . 'apple-touch-icon.png" />' . "\n"
                . '<link rel="icon" href="' . $dir . 'favicon.svg" type="image/svg+xml" />' . "\n",
            tpl_favicon(['favicon', 'mobile', 'generic', 'unknown'])
        );
    }

    public function testIncludedFile(): void
    {
        global $conf, $config_cascade;
        $dir = io_mktmpdir();
        io_saveFile("$dir/template/tplonly.html", 'template');
        foreach (['local', 'default'] as $name) {
            io_saveFile("$dir/$name/tpltest.html", $name);
        }
        $cascade = $config_cascade;
        $config_cascade['main'] = ['local' => ["$dir/local/a.php"], 'default' => ["$dir/default/a.php"]];
        try {
            $this->assertSame('local', $this->capture(fn() => tpl_includeFile('tpltest.html')));
            $this->assertSame('', $this->capture(fn() => tpl_includeFile('missing.html')));
            $conf['template'] = str_repeat('../', 20) . "$dir/template";
            $this->assertSame('template', $this->capture(fn() => tpl_includeFile('tplonly.html')));
        } finally {
            $config_cascade = $cascade;
        }
    }
}
