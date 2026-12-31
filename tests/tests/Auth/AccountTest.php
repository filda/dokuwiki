<?php

namespace dokuwiki\test\Auth;

use dokuwiki\Auth\Profile;
use dokuwiki\Auth\Registration;
use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * Changes that a plugin, a typing error or a wrong password prevents
 */
class AccountTest extends DokuWikiTest
{
    use MessageCollector;

    private AuthRecordingPlugin $backend;

    public function setUp(): void
    {
        parent::setUp();
        global $auth;
        $this->backend = new AuthRecordingPlugin([
            'addUser' => true,
            'delUser' => true,
            'modPass' => true,
            'modName' => true,
            'modMail' => true,
        ]);
        $auth = $this->backend;
        $_SERVER['REMOTE_USER'] = 'jane';
        unset($_COOKIE[DOKU_COOKIE], $_SESSION[DOKU_COOKIE]);
        $this->collectMessages();
    }

    /**
     * @param array<string, string> $data
     */
    private function post(array $data): Input
    {
        $_POST = $data + ['save' => '1', 'sectok' => getSecurityToken()];
        $_REQUEST = $_POST;
        $GLOBALS['INPUT'] = new Input();
        return $GLOBALS['INPUT'];
    }

    public function testRegistrationComparesThePasswordsAsText(): void
    {
        global $lang;
        $input = $this->post([
            'login' => 'john',
            'fullname' => 'John',
            'email' => 'john@example.com',
            'pass' => '0123',
            'passchk' => '123',
        ]);

        $this->assertFalse((new Registration($this->backend, $input, false))->register());
        $this->assertSame([$lang['regbadpass']], $this->messages);
        $this->assertSame([], $this->backend->calls);
    }

    public function testProfileComparesThePasswordsAsText(): void
    {
        global $lang;
        $input = $this->post([
            'fullname' => 'Jane',
            'email' => 'jane@example.com',
            'newpass' => '1e1',
            'passchk' => '10',
        ]);

        $this->assertFalse((new Profile($this->backend, $input, false))->update());
        $this->assertSame([$lang['regbadpass']], $this->messages);
        $this->assertSame([], $this->backend->calls);
    }

    public function testPluginPreventsTheChanges(): void
    {
        global $EVENT_HANDLER, $lang;
        $EVENT_HANDLER->register_hook('AUTH_USER_CHANGE', 'BEFORE', null, function (Event $event) {
            $event->preventDefault();
        });
        $input = $this->post(['fullname' => 'Jane', 'email' => 'jane@example.com', 'delete' => '1']);
        $profile = new Profile($this->backend, $input, false);

        $this->assertFalse($profile->update());
        $this->assertSame([$lang['proffail']], $this->messages);

        $input->post->set('confirm_delete', '1');
        $this->assertFalse($profile->delete());
        $this->assertSame('jane', $_SERVER['REMOTE_USER']);
        $this->assertSame([], $this->backend->calls);
    }

    public function testDeleteWithWrongPassword(): void
    {
        global $lang;
        $input = $this->post(['delete' => '1', 'confirm_delete' => '1', 'oldpass' => 'wrong']);

        $this->assertFalse((new Profile($this->backend, $input, true))->delete());
        $this->assertSame([$lang['badpassconfirm']], $this->messages);
        $this->assertSame([], $this->backend->calls);
    }
}
