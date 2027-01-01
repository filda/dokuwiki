<?php

namespace dokuwiki\test\Edit;

use dokuwiki\Edit\PageLock;
use dokuwiki\Edit\PageNotification;
use dokuwiki\Edit\PageTemplate;
use dokuwiki\Edit\WordBlock;
use dokuwiki\Extension\Event;
use dokuwiki\HTTP\Redirect;
use dokuwiki\Info\Breadcrumbs;
use dokuwiki\Info\HostNames;
use dokuwiki\Input\Input;
use dokuwiki\Session;
use DokuWikiTest;
use TestRequest;

/**
 * The classes for pages and requests use the values from their constructors, not the global ones
 */
class RequestClassesTest extends DokuWikiTest
{
    public function testLockOfTheGivenUser(): void
    {
        $jane = new PageLock('jane', 900);
        $john = new PageLock('john', 900);
        $jane->lock('locks:page');

        $this->assertSame('jane', $john->getOwner('locks:page'));
        $this->assertFalse($john->unlock('locks:page'));
        $this->assertFalse((new PageLock('john', -1))->getOwner('locks:page'), 'expired');

        (new PageLock('jane', 0))->lock('locks:off');
        $this->assertFileDoesNotExist(wikiLockFN('locks:off'));
    }

    public function testTemplateOfTheGivenUser(): void
    {
        $user = ['name' => 'Jane Doe', 'mail' => 'jane@example.com'];
        $template = new PageTemplate('/none', '-', '%Y', 'jane', $user);
        $data = ['id' => 'a-page', 'tpl' => '@PAGE@ @USER@ @NAME@ @MAIL@ @DATE@'];

        $this->assertSame('a page jane Jane Doe jane@example.com ' . date('Y'), $template->parse($data));
    }

    public function testWordBlock(): void
    {
        $spam = 'http://example.com/fetish';

        $this->assertTrue((new WordBlock(true, $spam, new Input(), null))->isBlocked());
        $this->assertFalse((new WordBlock(true, 'harmless', new Input(), null))->isBlocked());
        $this->assertFalse((new WordBlock(false, $spam, new Input(), null))->isBlocked());
    }

    public function testNotificationOfTheGivenRecipients(): void
    {
        global $EVENT_HANDLER;
        $recipients = [];
        $EVENT_HANDLER->register_hook('MAIL_MESSAGE_SEND', 'BEFORE', null, function (Event $event) use (&$recipients) {
            /** @var array{bcc: string} $data */
            $data = $event->data;
            $recipients[] = $data['bcc'];
            $event->preventDefault();
        });

        (new PageNotification('own@example.com', true, 'jane'))->send('notified:page', 'admin');
        (new PageNotification('', true, 'jane'))->send('notified:page', 'admin');

        $this->assertSame(['own@example.com'], $recipients);
    }

    public function testBreadcrumbsNeedAVisiblePage(): void
    {
        io_saveFile(wikiFN('crumbs:own'), 'text');
        Session::getInstance()->set('bc', ['a' => 'a', 'b' => 'b']);

        $this->assertSame(['a' => 'a', 'b' => 'b'], (new Breadcrumbs('crumbs:own', 'edit', AUTH_READ, 2))->get());
        $this->assertSame(['a' => 'a', 'b' => 'b'], (new Breadcrumbs('crumbs:own', 'show', AUTH_NONE, 2))->get());
        $this->assertSame(
            ['b' => 'b', 'crumbs:own' => 'own'],
            (new Breadcrumbs('crumbs:own', 'show', AUTH_READ, 2))->get()
        );
    }

    public function testHostNamesAreOnlyLookedUpWhenEnabled(): void
    {
        $this->assertSame('127.0.0.1', (new HostNames(false))->get('127.0.0.1'));
        $this->assertSame(gethostbyaddr('127.0.0.1'), (new HostNames(true))->get('127.0.0.1'));
    }

    public function testRedirectRemovesLineBreaks(): void
    {
        $request = new TestRequest();
        $sent = null;
        $request->setServer('HTTP_HOST', 'wiki.example.com');
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('DOKUWIKI_STARTED', 'BEFORE', null, function () use (&$sent): void {
            (new Redirect(new Input(), null))->send("https://example.com/\r\nX-Injected: 1");
            $sent = true;
        });
        $response = $request->get(['id' => 'start']);

        $this->assertTrue($sent);
        $this->assertSame('https://example.com/X-Injected: 1', $response->getData('send_redirect')[0]);
    }
}
