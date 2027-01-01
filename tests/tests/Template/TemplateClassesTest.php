<?php

namespace dokuwiki\test\Template;

use dokuwiki\Template\CssClasses;
use dokuwiki\Template\Navigation;
use dokuwiki\Template\PageDetails;
use dokuwiki\Template\PageTitle;
use dokuwiki\Template\PageToc;
use dokuwiki\Template\SearchForm;
use dokuwiki\Template\TemplateLanguage;
use dokuwiki\Template\TemplatePaths;

/**
 * The classes use the values of the constructor, the globals belong to another page
 */
class TemplateClassesTest extends \DokuWikiTest
{
    public function setUp(): void
    {
        parent::setUp();
        global $ACT, $conf, $ID, $INFO, $QUERY, $TOC;
        $ID = 'other:page';
        $ACT = 'edit';
        $QUERY = 'other words';
        $INFO = ['exists' => false];
        $TOC = null;
        $conf['template'] = 'other';
        $conf['youarehere'] = 0;
    }

    public function testFiles(): void
    {
        $paths = new TemplatePaths('own');
        $this->assertSame(DOKU_INC . 'lib/tpl/own/', $paths->getDirectory());
        $this->assertSame(DOKU_BASE . 'lib/tpl/own/', $paths->getUrl());

        $language = new TemplateLanguage(new TemplatePaths('dokuwiki'), 'own', 'cs', []);
        $this->assertSame(DOKU_INC . 'lib/tpl/dokuwiki/lang/en/missing.txt', $language->getFile('missing'));
    }

    public function testToc(): void
    {
        saveWikiText('tpl:own', "====== First ======\n\n===== Second =====\n\ntext", 'created');

        $this->assertStringContainsString('#second', (new PageToc('tpl:own', 'show', '', true, 2))->show(true));
        $this->assertSame('', (new PageToc('tpl:own', 'show', '', false, 2))->show(true));
    }

    public function testSearchForm(): void
    {
        ob_start();
        (new SearchForm('tpl:own', 'search', 'own words'))->show();
        $html = (string)ob_get_clean();

        $this->assertStringContainsString('value="tpl:own"', $html);
        $this->assertStringContainsString('value="own words"', $html);
    }

    public function testHierarchy(): void
    {
        $html = (string)(new Navigation(false, true, 'home', 'tpl:own'))->showHierarchy('/', true);

        $this->assertStringContainsString('data-wiki-id="home"', $html);
        $this->assertStringContainsString('data-wiki-id="tpl:own"', $html);
    }

    public function testDetails(): void
    {
        $info = ['exists' => true, 'filepath' => '/own/a.txt', 'rev' => '', 'lastmod' => 1];
        $info += ['editor' => '', 'locked' => ''];

        $short = new PageDetails('tpl:own', $info, false, '/own/old', '/own', '');
        $this->assertStringStartsWith('<bdi>a.txt</bdi>', (string)$short->show(true));
        $this->assertFalse($short->showUser());

        $full = new PageDetails('tpl:own', $info, true, '/own/old', '/own', '');
        $this->assertStringStartsWith('<bdi>/own/a.txt</bdi>', (string)$full->show(true));
    }

    public function testTitleAndClasses(): void
    {
        $this->assertSame('tpl:own - Backlinks', (new PageTitle('tpl:own', 'backlink', 'en'))->show(null, true));
        $this->assertSame(
            'dokuwiki mode_show tpl_own loggedIn  home',
            (new CssClasses('home', 'show', 'own', 'home', true, true))->get()
        );
    }
}
