<?php

namespace dokuwiki\test\inc;

use dokuwiki\Extension\Event;
use dokuwiki\Extension\PluginController;
use dokuwiki\Input\Input;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * Backends that fail or log in the users themselves, and the login with incomplete data
 */
class AuthSetupTest extends DokuWikiTest
{
    use MessageCollector;

    private PluginController $plugins;

    /** @var list<mixed> the users and passwords given to the external login */
    private array $trusted = [];

    public function setUp(): void
    {
        parent::setUp();
        global $plugin_controller, $auth, $conf;
        $this->plugins = $plugin_controller;
        $conf['useacl'] = 1;
        $conf['authtype'] = 'fake';
        $auth = null;
        unset($_SERVER['REMOTE_USER'], $_COOKIE[DOKU_COOKIE], $_SESSION[DOKU_COOKIE]);
        $this->collectMessages();
    }

    protected function tearDown(): void
    {
        global $plugin_controller;
        $plugin_controller = $this->plugins;
        parent::tearDown();
    }

    /**
     * @param array<string, string> $request
     */
    private function setupAuth(AuthRecordingPlugin $backend, array $request = []): bool
    {
        global $plugin_controller, $INPUT;
        $plugin_controller = $this->createStub(PluginController::class);
        $plugin_controller->method('getList')->willReturn(['other', 'fake']);
        $plugin_controller->method('load')->willReturnCallback(
            fn(string $type, string $name) => "$type $name" === 'auth fake' ? $backend : null
        );
        $_REQUEST = $request;
        $_POST = $request;
        $INPUT = new Input();
        return auth_setup();
    }

    /**
     * @param bool|null $result what the login of the backend returns
     */
    private function externalBackend(?bool $result): AuthRecordingPlugin
    {
        $trusted = &$this->trusted;
        return new class ($result, $trusted) extends AuthRecordingPlugin {
            /**
             * @param list<mixed> $trusted
             */
            public function __construct(private readonly ?bool $result, private array &$trusted)
            {
                parent::__construct(['external' => true]);
            }

            /**
             * @return bool|null
             */
            public function trustExternal($user, $pass, $sticky = false)
            {
                $this->trusted[] = [$user, $pass, $sticky];
                return $this->result;
            }
        };
    }

    public function testFailedBackend(): void
    {
        global $auth, $AUTH_ACL, $USERINFO, $lang;
        $AUTH_ACL = ["*\t@ALL\t8"];
        $USERINFO = ['name' => 'Jane'];
        $_SERVER['REMOTE_USER'] = 'jane';
        $backend = new AuthRecordingPlugin();
        $backend->success = false;

        $this->assertFalse($this->setupAuth($backend, ['u' => 'jane', 'p' => 'secret']));

        $this->assertNull($auth);
        $this->assertSame([], $AUTH_ACL);
        $this->assertNull($GLOBALS['USERINFO']);
        $this->assertArrayNotHasKey('REMOTE_USER', $_SERVER);
        $this->assertSame([$lang['authtempfail']], $this->messages);
        // the backend that does not work is not asked to log off
        $this->assertFalse($backend->loggedOff);
    }

    public function testExternalLogin(): void
    {
        $this->assertTrue($this->setupAuth($this->externalBackend(true), ['u' => 'jane', 'p' => 'wrong', 'r' => '1']));
        $this->assertSame([['jane', 'wrong', true]], $this->trusted);
        // the backend is responsible for the rest
        $this->assertArrayNotHasKey('REMOTE_USER', $_SERVER);
        $this->assertSame([], $this->messages);
    }

    public function testRefusedExternalLogin(): void
    {
        $this->assertTrue($this->setupAuth($this->externalBackend(false), ['u' => 'jane', 'p' => 'secret']));
        $this->assertArrayNotHasKey('REMOTE_USER', $_SERVER);
    }

    public function testExternalLoginWithoutResultUsesThePassword(): void
    {
        $this->assertTrue($this->setupAuth($this->externalBackend(null), ['u' => 'jane', 'p' => 'secret']));
        $this->assertSame('jane', $_SERVER['REMOTE_USER']);
    }

    public function testLoginCheckEventData(): void
    {
        global $EVENT_HANDLER;
        $seen = [];
        $EVENT_HANDLER->register_hook('AUTH_LOGIN_CHECK', 'BEFORE', null, function (Event $event) use (&$seen) {
            $seen = $event->data;
        });

        $this->setupAuth(new AuthRecordingPlugin(), ['u' => 'jane', 'p' => 'secret', 'r' => '1']);
        $this->assertSame(['user' => 'jane', 'password' => 'secret', 'sticky' => true, 'silent' => false], $seen);
    }

    public function testSessionThatMayNotBeUsed(): void
    {
        global $auth;
        $auth = new class extends AuthRecordingPlugin {
            public function useSessionCache($user): bool
            {
                return $user !== 'jane';
            }
        };
        $encrypted = auth_encrypt('secret', auth_cookiesalt(true, true));
        $_COOKIE[DOKU_COOKIE] = base64_encode('jane') . '|0|' . base64_encode($encrypted);
        $this->assertTrue(auth_setCookie('jane', $encrypted, false));
        $auth->users['jane']['pass'] = 'changed';

        $this->assertFalse(auth_login('', ''));
        $this->assertArrayNotHasKey('REMOTE_USER', $_SERVER);
    }

    public function testIncompleteCookies(): void
    {
        global $auth;
        $auth = new AuthRecordingPlugin();

        $_COOKIE[DOKU_COOKIE] = base64_encode('jane');
        $this->assertSame(['jane', false, ''], auth_getCookie());
        $this->assertFalse(auth_login('', ''));

        $_COOKIE[DOKU_COOKIE] = '|1|' . base64_encode('x');
        $this->assertSame(['', true, 'x'], auth_getCookie());
        $this->assertFalse(auth_login('', ''));

        $_COOKIE[DOKU_COOKIE] = '';
        $this->assertSame(['', false, ''], auth_getCookie());
        $this->assertFalse(auth_login('', ''));
        $this->assertSame([], $this->messages);
    }

    public function testLoginOfUnknownUser(): void
    {
        global $auth, $USERINFO;
        $auth = new AuthRecordingPlugin();

        $this->assertTrue(auth_setCookie('ghost', 'encrypted', true));
        $this->assertFalse($USERINFO);
    }
}
