<?php

namespace dokuwiki\test\Auth;

use dokuwiki\Auth\Profile;
use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * Changes that a plugin or a wrong password prevents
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
