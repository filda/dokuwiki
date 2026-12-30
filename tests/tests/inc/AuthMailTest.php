<?php

namespace dokuwiki\test\inc;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * Registration and passwords sent by mail
 */
class AuthMailTest extends DokuWikiTest
{
    use MessageCollector;

    private AuthRecordingPlugin $authPlugin;

    /** @var list<array{to: string, bcc: string, subject: string, body: string}> */
    private array $mails = [];

    private bool $mailResult = true;

    public function setUp(): void
    {
        parent::setUp();
        global $auth, $conf, $EVENT_HANDLER;

        $this->authPlugin = new AuthRecordingPlugin(['addUser' => true, 'modPass' => true]);
        $auth = $this->authPlugin;
        $conf['autopasswd'] = 1;
        $conf['registernotify'] = '';
        $this->collectMessages();
        $EVENT_HANDLER->register_hook('MAIL_MESSAGE_SEND', 'BEFORE', null, function (Event $event) {
            /** @var array{to: string|null, bcc: string|null, subject: string, body: string, success: bool} $data */
            $data = &$event->data;
            $this->mails[] = [
                'to' => (string)$data['to'],
                'bcc' => (string)$data['bcc'],
                'subject' => $data['subject'],
                'body' => $data['body'],
            ];
            $data['success'] = $this->mailResult;
            $event->preventDefault();
        });
    }

    /**
     * @param array<string, string> $data
     */
    private function register(array $data = []): bool
    {
        global $INPUT;
        $_POST = $data + ['save' => '1', 'login' => 'john', 'fullname' => 'John Doe', 'email' => 'john@example.com'];
        $_REQUEST = $_POST;
        $INPUT = new Input();

        // the backend knows the new user as soon as it is created
        $this->authPlugin->users['john'] = [
            'pass' => '',
            'name' => 'John Doe',
            'mail' => 'john@example.com',
            'grps' => ['user'],
        ];
        return register();
    }

    /**
     * The password of the only recorded change of a user
     */
    private function getCreatedPassword(): string
    {
        $this->assertCount(1, $this->authPlugin->calls);
        [$type, $arguments] = $this->authPlugin->calls[0];
        $this->assertSame('create', $type);
        $this->assertIsString($arguments[1]);
        return $arguments[1];
    }

    public function testSendPassword(): void
    {
        global $lang;

        $this->assertTrue(auth_sendPassword('jane', 'pass<word>'));

        $this->assertCount(1, $this->mails);
        $this->assertSame('Jane Doe <jane@example.com>', $this->mails[0]['to']);
        $this->assertStringContainsString($lang['regpwmail'], $this->mails[0]['subject']);
        $this->assertStringContainsString('Jane Doe', $this->mails[0]['body']);
        $this->assertMatchesRegularExpression('/\bjane\b/', $this->mails[0]['body']);
        $this->assertStringContainsString('pass<word>', $this->mails[0]['body']);
        $this->assertSame([], $this->messages);
    }

    public function testSendPasswordFails(): void
    {
        $this->mailResult = false;
        $this->assertFalse(auth_sendPassword('jane', 'secret'));
        $this->assertCount(1, $this->mails);
    }

    public function testSendPasswordWithoutAddress(): void
    {
        global $auth;
        $this->authPlugin->users['nomail'] = ['pass' => 'x', 'name' => 'No Mail', 'mail' => '', 'grps' => []];
        $this->assertFalse(auth_sendPassword('nomail', 'secret'));
        $this->assertFalse(auth_sendPassword('ghost', 'secret'));

        $auth = null;
        $this->assertFalse(auth_sendPassword('jane', 'secret'));
        $this->assertSame([], $this->mails);
    }

    public function testRegisterWithGeneratedPassword(): void
    {
        global $lang;

        $this->assertTrue($this->register(['pass' => 'ignored', 'passchk' => 'different']));

        $password = $this->getCreatedPassword();
        $this->assertSame(12, strlen($password));
        $this->assertCount(1, $this->mails);
        $this->assertStringContainsString('john@example.com', $this->mails[0]['to']);
        $this->assertStringContainsString($password, $this->mails[0]['body']);
        $this->assertSame([$lang['regsuccess']], $this->messages);
        $this->assertSame(['success'], $this->messageLevels);
    }

    public function testRegisterWhenThePasswordCannotBeSent(): void
    {
        global $lang;
        $this->mailResult = false;

        $this->assertFalse($this->register());
        $this->assertCount(1, $this->authPlugin->calls);
        $this->assertSame([$lang['regmailfail']], $this->messages);
        $this->assertSame(['error'], $this->messageLevels);
    }

    public function testRegisterNotifiesTheAdmin(): void
    {
        global $conf;
        $conf['autopasswd'] = 0;
        $conf['registernotify'] = 'admin@example.com';

        $this->assertTrue($this->register(['pass' => 'pw123', 'passchk' => 'pw123']));

        $this->assertSame('pw123', $this->getCreatedPassword());
        $this->assertCount(1, $this->mails);
        $this->assertStringContainsString('admin@example.com', $this->mails[0]['bcc']);
        $this->assertStringContainsString('John Doe', $this->mails[0]['body']);
        $this->assertStringNotContainsString('pw123', $this->mails[0]['body']);
    }

    public function testFailedRegistrationSendsNothing(): void
    {
        global $conf;
        $conf['registernotify'] = 'admin@example.com';
        $this->authPlugin->modResult = false;

        $this->assertFalse($this->register());
        $this->assertSame([], $this->mails);
    }
}
