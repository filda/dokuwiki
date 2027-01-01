<?php

namespace dokuwiki\test\Ui;

use dokuwiki\Info\Messages;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\Ui\Button;
use dokuwiki\Ui\DebugInfo;
use dokuwiki\Ui\SectionEdit;
use dokuwiki\Ui\Signature;
use DokuWikiTest;

/**
 * The classes for parts of a page use the values from their constructors, not the global ones
 */
class PageElementsTest extends DokuWikiTest
{
    public function testButtonWithRewrittenAddress(): void
    {
        $address = DOKU_BASE . DOKU_SCRIPT;

        $this->assertStringContainsString("action=\"$address\"", (new Button(0))->get('edit', 'own', '', []));
        $this->assertStringContainsString("action=\"$address/own\"", (new Button(2))->get('edit', 'own', '', []));
    }

    public function testSectionButtonOfTheGivenPage(): void
    {
        $info = ['writable' => true, 'rev' => '', 'lastmod' => 42];
        $button = ['target' => 'section', 'name' => 'Own', 'secid' => 1];

        $html = (new SectionEdit('own:page', $info))->getButton($button);
        $this->assertStringContainsString('name="rev" value="42"', $html);
        $this->assertStringContainsString('own:page', $html);

        $info['writable'] = false;
        $this->assertSame('ab', (new SectionEdit('own:page', $info))->addButtons('a<!-- EDIT{} -->b'));
    }

    public function testSignature(): void
    {
        $info = ['userinfo' => ['name' => 'Jane Doe', 'mail' => 'jane@example.com']];

        $this->assertSame(
            '"Jane Doe jane@example.com jane"',
            (new Signature('@NAME@ @MAIL@ @USER@', 'jane', $info))->get()
        );
        $this->assertSame('" jane"', (new Signature('@NAME@ @USER@', 'jane', null))->get());
    }

    public function testMessagesForManagers(): void
    {
        $info = ['ismanager' => true, 'isadmin' => false];
        $message = ['msg' => 'x', 'allow' => MSG_MANAGERS_ONLY];

        $this->assertTrue((new Messages($info, new AuthRecordingPlugin()))->isAllowed($message));
        $this->assertFalse((new Messages($info, null))->isAllowed($message), 'without users');
    }

    public function testDebugInfoShowsTheGivenSettings(): void
    {
        global $conf;
        $conf['title'] = 'Global title';

        ob_start();
        (new DebugInfo(['title' => 'Own title'], ['id' => 'own:page'], null))->show();
        $html = (string)ob_get_clean();

        $this->assertStringContainsString('Own title', $html);
        $this->assertStringContainsString('own:page', $html);
        $this->assertStringNotContainsString('Global title', $html);
        $this->assertStringNotContainsString('Auth backend capabilities', $html);
    }
}
