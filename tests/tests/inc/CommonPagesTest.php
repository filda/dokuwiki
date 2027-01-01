<?php

use dokuwiki\Extension\Event;
use dokuwiki\test\mock\AuthRecordingPlugin;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Functions for pages and requests in inc/common.php
 */
class CommonPagesTest extends DokuWikiTest
{
    /** @var array<array{bcc: string, subject: string}> */
    private array $mails = [];

    public function setUp(): void
    {
        parent::setUp();
        global $auth, $conf, $EVENT_HANDLER;
        $auth = new AuthRecordingPlugin();
        $conf['notify'] = '';
        $conf['subscribers'] = 0;
        unset($_SERVER['REMOTE_USER']);
        $EVENT_HANDLER->register_hook('MAIL_MESSAGE_SEND', 'BEFORE', null, function (Event $event): void {
            /** @var array{bcc: string, subject: string, success: bool} $data */
            $data = &$event->data;
            $this->mails[] = ['bcc' => $data['bcc'], 'subject' => $data['subject']];
            $data['success'] = true;
            $event->preventDefault();
        });
    }

    public function testSecurityTokenIsOnlyCheckedForUsers(): void
    {
        global $INPUT, $MSG;
        $MSG = [];
        $this->assertSame('', getSecurityToken());
        $this->assertTrue(checkSecurityToken('wrong'));

        $_SERVER['REMOTE_USER'] = 'jane';
        $this->assertTrue(checkSecurityToken(getSecurityToken()));
        $INPUT->set('sectok', getSecurityToken());
        $this->assertTrue(checkSecurityToken());
        $this->assertSame([], $MSG);

        $this->assertFalse(checkSecurityToken('wrong'));
        $this->assertCount(1, $MSG);
    }

    public function testJsinfo(): void
    {
        global $ACT, $conf, $ID, $INFO, $JSINFO;
        $ID = 'ns:page';
        $ACT = 'show';
        $INFO = ['namespace' => 'ns'];
        $JSINFO = ['plugin' => 'kept'];
        $conf['useheading'] = 'content';

        jsinfo();

        $this->assertSame([
            'plugin' => 'kept',
            'id' => 'ns:page',
            'namespace' => 'ns',
            'ACT' => 'show',
            'useHeadingNavigation' => 0,
            'useHeadingContent' => 1,
        ], $JSINFO);
    }

    public function testPageinfoKnowsTheDraftAndTheLock(): void
    {
        global $ID, $INFO;
        $ID = 'pageinfo:locked';
        $_SERVER['REMOTE_USER'] = 'john';
        lock($ID);
        $_SERVER['REMOTE_USER'] = 'jane';
        $INFO = ['id' => $ID];
        $draft = getCacheName("jane\n$ID", '.draft');
        io_saveFile($draft, 'draft');

        $info = pageinfo();

        $this->assertSame('john', $info['locked']);
        $this->assertFalse($info['editable']);
        $this->assertSame($draft, $info['draft']);
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function conProvider(): array
    {
        return [
            'line breaks are added' => ['a', 'b', 'c', "a\nb\nc"],
            'line breaks are there' => ["a\n", "b\n", 'c', "a\nb\nc"],
            'line breaks of the neighbours' => ['a', "\nb", "\nc", "a\nb\nc"],
            'only the text' => ['', 'b', '', 'b'],
        ];
    }

    #[DataProvider('conProvider')]
    public function testCon(string $pre, string $text, string $suf, string $pretty): void
    {
        $this->assertSame($pretty, con($pre, $text, $suf, true));
        $this->assertSame($pre . $text . $suf, con($pre, $text, $suf));
    }

    public function testRawWikiSlices(): void
    {
        io_saveFile(wikiFN('slices:page'), '0123456789');

        $this->assertSame(['012', '345', '6789'], rawWikiSlices('4-7', 'slices:page'));
        $this->assertSame(['', '012345', '6789'], rawWikiSlices('-7', 'slices:page'));
        $this->assertSame(['012', '3456789', ''], rawWikiSlices('4-', 'slices:page'));
    }

    public function testPageTemplateKnowsTheUser(): void
    {
        global $conf, $USERINFO;
        $conf['sepchar'] = '_';
        $conf['dformat'] = '%Y';
        $_SERVER['REMOTE_USER'] = 'jane';
        $USERINFO = ['name' => 'Jane Doe', 'mail' => 'jane@example.com'];
        $data = [
            'id' => 'some:name_space:new_page',
            'tpl' => '@USER@ @NAME@ @MAIL@ @DATE@ @!!CURNS@ @!FILE!@ @!!PAGE@ @!PAGE!@',
        ];

        $expected = 'jane Jane Doe jane@example.com ' . date('Y') . ' Name_space NEW_PAGE New Page NEW PAGE';
        $this->assertSame($expected, parsePageTemplate($data));
        $this->assertSame($expected, $data['tpl']);

        $USERINFO = null;
        $data['tpl'] = '[@NAME@@MAIL@]';
        $this->assertSame('[]', parsePageTemplate($data));
    }

    public function testUnlockTellsWhetherTheLockWasRemoved(): void
    {
        $_SERVER['REMOTE_USER'] = 'jane';
        $this->assertFalse(unlock('unlock:page'));

        lock('unlock:page');
        $this->assertTrue(unlock('unlock:page'));
    }

    public function testNotifySendsTheChangeToTheAdmin(): void
    {
        global $conf;
        saveWikiText('notify:page', 'text', 'created');
        $this->assertFalse(notify('notify:page', 'admin'), 'nobody is configured');

        $conf['notify'] = 'admin@example.com';
        $this->assertTrue(notify('notify:page', 'admin'));

        $this->assertCount(1, $this->mails);
        $this->assertSame('admin@example.com', $this->mails[0]['bcc']);
        $this->assertStringContainsString('notify:page', $this->mails[0]['subject']);
    }

    public function testNotifySendsTheChangeToTheSubscribers(): void
    {
        global $conf, $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('COMMON_NOTIFY_ADDRESSLIST', 'BEFORE', null, function (Event $event): void {
            /** @var array{addresslist: string} $data */
            $data = &$event->data;
            $data['addresslist'] = 'subscriber@example.com';
        });
        saveWikiText('notify:subscribed', 'text', 'created');
        $this->assertFalse(notify('notify:subscribed', 'subscribers'), 'subscriptions are off');

        $conf['useacl'] = 1;
        $conf['subscribers'] = 1;
        $_SERVER['REMOTE_USER'] = 'jane';
        $this->assertFalse(notify('notify:subscribed', 'subscribers', '', '', true), 'minor edit');
        $this->assertSame([], $this->mails);

        $this->assertTrue(notify('notify:subscribed', 'subscribers'));
        $this->assertSame(['subscriber@example.com'], array_column($this->mails, 'bcc'));
        $this->assertFalse(notify('notify:subscribed', 'others'));
    }
}
