<?php

namespace dokuwiki\test\Template;

use dokuwiki\Input\Input;
use dokuwiki\Template\DetailImage;
use dokuwiki\Template\ImageMetadata;
use dokuwiki\Template\LicenseNotice;
use dokuwiki\Template\MediaDetailPanel;
use dokuwiki\Template\MediaFilePanel;
use dokuwiki\Template\MediaPopup;
use dokuwiki\Template\TemplatePaths;
use dokuwiki\Template\TemplateResources;

/**
 * The classes use the values of the constructor, the globals belong to another file
 */
class MediaClassesTest extends \DokuWikiTest
{
    private const IMAGE = 'wiki:dokuwiki-128.png';

    public function setUp(): void
    {
        parent::setUp();
        global $conf, $DEL, $IMG, $imgMeta, $INUSE, $NS, $SRC;
        $conf['license'] = '';
        $conf['mediarevisions'] = 1;
        $conf['template'] = 'other';
        $conf['userewrite'] = 0;
        $DEL = 'other.png';
        $IMG = 'other.png';
        $imgMeta = null;
        $INUSE = ['other'];
        $NS = 'other';
        $SRC = null;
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

    public function testImage(): void
    {
        $image = new DetailImage(self::IMAGE, '', 'recache', new ImageMetadata(mediaFN(self::IMAGE)));

        $html = $this->capture(fn() => $image->show(0, 0, false));

        $this->assertStringContainsString('width="128" height="128"', $html);
        $this->assertStringContainsString('alt="dokuwiki-128.png"', $html);
        $this->assertStringContainsString('cache=recache', $html);
    }

    public function testPopup(): void
    {
        $popup = new MediaPopup('wiki', AUTH_READ, '', self::IMAGE, null, new Input());

        $html = $this->capture(fn() => $popup->showContent());
        $this->assertStringContainsString('id="h_:wiki:dokuwiki-128.png"', $html);
        $this->assertStringContainsString('ns=wiki', $this->capture(fn() => $popup->showTree()));
    }

    public function testPanels(): void
    {
        $files = new MediaFilePanel('wiki', AUTH_READ, '', new Input());
        $this->assertStringContainsString('<strong>wiki</strong>', $this->capture(fn() => $files->show()));

        $details = new MediaDetailPanel(false, false, new Input());
        // @phpstan-ignore argument.type (documented as bool)
        $html = $this->capture(fn() => $details->show(self::IMAGE, ''));
        $this->assertStringContainsString('>' . self::IMAGE . '</a></strong>', $html);
    }

    public function testLicense(): void
    {
        $notice = new LicenseNotice('own', ['own' => ['name' => 'Own', 'url' => 'https://example.com/']], '');

        $this->assertSame(
            '<bdi><a href="https://example.com/" rel="license" class="urlextern">Own</a></bdi>',
            strstr((string)$notice->show('', false, true, false), '<bdi>')
        );
    }

    public function testResources(): void
    {
        $dir = io_mktmpdir();
        io_saveFile("$dir/own.html", 'own');
        $resources = new TemplateResources(new TemplatePaths('dokuwiki'), ['local' => ["$dir/local.php"]]);

        $this->assertSame('own', $this->capture(fn() => $resources->includeFile('own.html')));
        $this->assertStringContainsString(DOKU_BASE . 'lib/tpl/dokuwiki/images/', $resources->getIconTags());
    }
}
