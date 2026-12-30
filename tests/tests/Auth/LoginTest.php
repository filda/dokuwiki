<?php

namespace dokuwiki\test\Auth;

use dokuwiki\Auth\Login;
use dokuwiki\Auth\TokenLogin;
use dokuwiki\Input\Input;
use dokuwiki\JWT;
use dokuwiki\Session;
use dokuwiki\test\mock\AuthRecordingPlugin;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * When the session is trusted, and the request that gets the user
 */
class LoginTest extends DokuWikiTest
{
    private AuthRecordingPlugin $backend;

    private Input $input;

    private string $purgeFile;

    public function setUp(): void
    {
        parent::setUp();
        global $auth;
        $this->backend = new AuthRecordingPlugin();
        $auth = $this->backend;
        unset($_SERVER['REMOTE_USER'], $_COOKIE[DOKU_COOKIE], $_SESSION[DOKU_COOKIE]);
        $this->input = new Input();
        $this->purgeFile = self::getTmpDir() . '/login-purge';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->purgeFile)) {
            unlink($this->purgeFile);
        }
        parent::tearDown();
    }

    private function login(?AuthRecordingPlugin $backend): Login
    {
        return new Login($backend, $this->input, 900, $this->purgeFile, '/', false, null);
    }

    /**
     * @return array<string, array{int, int|null, bool}>
     */
    public static function provideAges(): array
    {
        return [
            'fresh' => [890, null, true],
            'timeout' => [910, null, false],
            'users changed before the login' => [10, 20, true],
            'users changed after the login' => [20, 10, false],
        ];
    }

    /**
     * @param int $age of the login in seconds
     * @param int|null $purgeAge age of the last change of the users
     * @param bool $isTrusted
     */
    #[DataProvider('provideAges')]
    public function testAgeOfTheSession(int $age, ?int $purgeAge, bool $isTrusted): void
    {
        // the password is wrong, so only a trusted session logs the user in
        $password = auth_encrypt('old password', auth_cookiesalt(true, true));
        $this->login($this->backend)->setCookie('jane', $password, false);
        $_COOKIE[DOKU_COOKIE] = base64_encode('jane') . '|0|' . base64_encode($password);
        /** @var array<string, mixed> $session */
        $session = Session::getInstance()->get('auth');
        Session::getInstance()->set('auth', ['time' => time() - $age] + $session);
        if ($purgeAge !== null) {
            touch($this->purgeFile, time() - $purgeAge);
        }

        $this->assertSame($isTrusted, $this->login($this->backend)->login('', ''));
        $this->assertSame($isTrusted, $this->input->server->has('REMOTE_USER'));
    }

    public function testWithoutABackend(): void
    {
        $login = $this->login(null);
        $this->input->server->set('REMOTE_USER', 'jane');

        $this->assertFalse($login->login('jane', 'secret'));
        $this->assertFalse($login->setCookie('jane', 'x', false));
        $this->assertSame('jane', $this->input->server->str('REMOTE_USER'));

        $login->logoff();
        $this->assertFalse($this->input->server->has('REMOTE_USER'));
    }

    public function testTokenSetsTheUserOfTheRequest(): void
    {
        $_SERVER['HTTP_X_DOKUWIKI_TOKEN'] = JWT::fromUser('jane')->getToken();

        $this->assertTrue((new TokenLogin($this->input))->login());
        $this->assertSame('jane', $this->input->server->str('REMOTE_USER'));
    }
}
