<?php

namespace dokuwiki\test\Action;

use dokuwiki\Extension\Event;

/**
 * The parts of the password reset that send mail: the request and the generated password
 */
class PasswordResetMailTest extends ActionTestCase
{
    private const TOKEN = '0123456789abcdef0123456789abcdef';

    /** @var list<array{to: string, subject: string, body: string}> */
    private array $mails = [];

    private bool $isMailSent = true;

    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        global $EVENT_HANDLER;
        $conf['autopasswd'] = 0;

        $EVENT_HANDLER->register_hook('MAIL_MESSAGE_SEND', 'BEFORE', null, function (Event $event): void {
            /** @var array{to: string, subject: string, body: string, success: bool} $data */
            $data = $event->data;
            $this->mails[] = ['to' => $data['to'], 'subject' => $data['subject'], 'body' => $data['body']];
            $data['success'] = $this->isMailSent;
            $event->preventDefault();
        });
    }

    private function requestReset(string $login = 'jane'): string
    {
        return $this->dispatch('resendpwd', ['save' => '1', 'login' => $login], 'POST');
    }

    /**
     * The token in the link of the only mail
     */
    private function mailedToken(): string
    {
        $this->assertCount(1, $this->mails);
        $link = preg_quote(wl('', ['do' => 'resendpwd', 'pwauth' => ''], true, '&'), '/');
        $this->assertMatchesRegularExpression("/^{$link}[a-f0-9]{32}$/m", $this->mails[0]['body']);
        preg_match("/^{$link}([a-f0-9]{32})$/m", $this->mails[0]['body'], $match);
        return $match[1] ?? '';
    }

    private function tokenFile(string $token): string
    {
        global $conf;
        return $conf['cachedir'] . '/' . $token[0] . '/' . $token . '.pwauth';
    }

    public function testRequestSendsLink(): void
    {
        global $lang;

        $this->assertSame('login', $this->requestReset(' jane '));

        $this->assertSame([$lang['resendpwdconfirm']], $this->messages);
        $this->assertSame(['success'], $this->messageLevels);
        $this->assertStringEqualsFile($this->tokenFile($this->mailedToken()), 'jane');
        $this->assertSame('Jane Doe <jane@example.com>', $this->mails[0]['to']);
        $this->assertStringContainsString($lang['regpwmail'], $this->mails[0]['subject']);
        $this->assertStringContainsString('Hi Jane Doe!', $this->mails[0]['body']);
        $this->assertSame([], $this->authPlugin->calls, 'the password is not changed yet');
    }

    public function testMailedLinkSetsPassword(): void
    {
        $this->requestReset();
        $token = $this->mailedToken();

        $this->assertSame('login', $this->dispatch(
            'resendpwd',
            ['pwauth' => $token, 'pass' => 'new', 'passchk' => 'new'],
            'POST'
        ));
        $this->assertSame([['modify', ['jane', ['pass' => 'new']]]], $this->authPlugin->calls);
        $this->assertFileDoesNotExist($this->tokenFile($token));
        $this->assertCount(1, $this->mails);
    }

    public function testNewPasswordsAreComparedAsText(): void
    {
        global $lang;
        io_saveFile($this->tokenFile(self::TOKEN), 'jane');

        $this->assertSame('resendpwd', $this->dispatch(
            'resendpwd',
            ['pwauth' => self::TOKEN, 'pass' => '0123', 'passchk' => '123'],
            'POST'
        ));
        $this->assertSame([$lang['regbadpass']], $this->messages);
        $this->assertSame([], $this->authPlugin->calls);
        $this->assertFileExists($this->tokenFile(self::TOKEN));
    }

    public function testEachRequestHasItsOwnToken(): void
    {
        $this->requestReset();
        $first = $this->mailedToken();
        $this->mails = [];
        $this->requestReset();

        $this->assertNotSame($first, $this->mailedToken());
    }

    public function testRequestReportsMailFailure(): void
    {
        global $lang;
        $this->isMailSent = false;

        $this->requestReset();
        $this->assertSame([$lang['regmailfail']], $this->messages);
        $this->assertSame(['error'], $this->messageLevels);
    }

    public function testUserWithoutMailAddress(): void
    {
        global $lang;
        $this->authPlugin->users['jane']['mail'] = '';

        $this->assertSame('resendpwd', $this->requestReset());
        $this->assertSame([$lang['resendpwdnouser']], $this->messages);
        $this->assertSame([], $this->mails);
    }

    /**
     * Open the link for a password that the wiki generates
     *
     * @return string the action after it
     */
    private function openLink(string $token): string
    {
        global $conf;
        $conf['autopasswd'] = 1;
        io_saveFile($this->tokenFile($token), 'jane');
        return $this->dispatch('resendpwd', ['pwauth' => $token]);
    }

    public function testGeneratedPasswordIsMailed(): void
    {
        global $lang;
        $token = self::TOKEN;

        $this->assertSame('login', $this->openLink($token));

        $this->assertCount(1, $this->authPlugin->calls);
        [$type, [$user, $changes]] = $this->authPlugin->calls[0];
        $this->assertSame(['modify', 'jane'], [$type, $user]);
        $this->assertIsArray($changes);
        $this->assertSame(['pass'], array_keys($changes));
        $this->assertIsString($changes['pass']);
        $this->assertGreaterThanOrEqual(8, strlen($changes['pass']));

        $this->assertCount(1, $this->mails);
        $this->assertSame('Jane Doe <jane@example.com>', $this->mails[0]['to']);
        $this->assertMatchesRegularExpression('/^Login +: jane$/m', $this->mails[0]['body']);
        $this->assertStringContainsString("Password : $changes[pass]\n", $this->mails[0]['body'] . "\n");
        $this->assertSame([$lang['resendpwdsuccess']], $this->messages);
        $this->assertSame(['success'], $this->messageLevels);
        $this->assertFileDoesNotExist($this->tokenFile($token));
    }

    public function testGeneratedPasswordIsNotMailedWhenTheBackendFails(): void
    {
        global $lang;
        $this->authPlugin->modResult = false;
        $token = self::TOKEN;

        $this->assertSame('resendpwd', $this->openLink($token));
        $this->assertSame([$lang['proffail']], $this->messages);
        $this->assertSame(['error'], $this->messageLevels);
        $this->assertSame([], $this->mails);
        $this->assertFileExists($this->tokenFile($token));
    }

    public function testGeneratedPasswordReportsMailFailure(): void
    {
        global $lang;
        $this->isMailSent = false;

        $this->assertSame('login', $this->openLink(self::TOKEN));
        $this->assertSame([$lang['regmailfail']], $this->messages);
        $this->assertSame(['error'], $this->messageLevels);
    }
}
