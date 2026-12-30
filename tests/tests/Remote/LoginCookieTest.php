<?php

namespace dokuwiki\test\Remote;

use dokuwiki\test\mock\LocalHttpServer;
use DokuWikiTest;

/**
 * The login cookie in the answers of a web server
 *
 * The wiki uses the test configuration: testuser/testpass is the superuser.
 */
class LoginCookieTest extends DokuWikiTest
{
    private static LocalHttpServer $server;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$server = new LocalHttpServer(__DIR__ . '/httpserver/router.php', ['DOKU_TEST_TMP' => TMP_DIR]);
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
        parent::tearDownAfterClass();
    }

    public function setUp(): void
    {
        parent::setUp();
        $this->configure([]);
    }

    protected function tearDown(): void
    {
        unlink(DOKU_CONF . 'local.protected.php');
        parent::tearDown();
    }

    /**
     * @param array<string, string|int> $settings
     */
    private function configure(array $settings): void
    {
        $settings += ['remote' => 1, 'remoteuser' => ''];
        $php = "<?php\n";
        foreach ($settings as $key => $value) {
            $php .= '$conf[' . var_export($key, true) . '] = ' . var_export($value, true) . ";\n";
        }
        file_put_contents(DOKU_CONF . 'local.protected.php', $php);
    }

    /**
     * @param list<string> $parameters
     * @return array{mixed, string[]} the result and the login cookies of the answer, without the prefix DW and the hash
     */
    private function call(string $method, array $parameters, string $cookie = ''): array
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => ['Content-Type: application/json', 'Cookie: ' . $cookie],
            'content' => json_encode($parameters, JSON_THROW_ON_ERROR),
        ]]);
        $stream = fopen(self::$server->url . '/lib/exe/jsonrpc.php/' . $method, 'r', false, $context);
        $this->assertIsResource($stream);
        $body = (string)stream_get_contents($stream);
        /** @var string[] $headers */
        $headers = stream_get_meta_data($stream)['wrapper_data'] ?? [];
        fclose($stream);

        /** @var array{result: mixed} $answer */
        $answer = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $cookies = preg_grep('/^Set-Cookie: DW[0-9a-f]{32}=/', $headers) ?: [];
        return [$answer['result'], array_values($cookies)];
    }

    /**
     * @return array{string, array<string, string>} the cookie as name=value and its attributes in lower case
     */
    private function parse(string $header): array
    {
        $parts = explode('; ', substr($header, strlen('Set-Cookie: ')));
        $cookie = array_shift($parts);
        $attributes = [];
        foreach ($parts as $part) {
            [$name, $value] = explode('=', $part, 2) + [1 => ''];
            $attributes[strtolower($name)] = $value;
        }
        return [$cookie, $attributes];
    }

    public function testLoginSendsTheCookie(): void
    {
        [$result, $cookies] = $this->call('core.login', ['testuser', 'testpass']);

        $this->assertTrue($result);
        $this->assertCount(1, $cookies);
        [$cookie, $attributes] = $this->parse($cookies[0]);
        $value = explode('|', rawurldecode(explode('=', $cookie, 2)[1]));
        $this->assertCount(3, $value);
        $this->assertSame('testuser', base64_decode($value[0]));
        $this->assertSame('0', $value[1]);
        $this->assertNotSame('', $value[2]);
        // without an expiry the browser deletes the cookie when it is closed
        $this->assertSame(['path' => '/', 'httponly' => '', 'samesite' => 'Lax'], $attributes);
    }

    public function testSettingsOfTheCookie(): void
    {
        $this->configure(['cookiedir' => '/wiki/', 'samesitecookie' => '']);

        [, $cookies] = $this->call('core.login', ['testuser', 'testpass']);
        $this->assertCount(1, $cookies);
        $this->assertSame(['path' => '/wiki/', 'httponly' => ''], $this->parse($cookies[0])[1]);
    }

    public function testFailedLoginSendsNoCookie(): void
    {
        [$result, $cookies] = $this->call('core.login', ['testuser', 'wrong']);

        $this->assertFalse($result);
        $this->assertSame([], $cookies);
    }

    public function testLogoffDeletesTheCookie(): void
    {
        [, $cookies] = $this->call('core.login', ['testuser', 'testpass']);
        [$cookie] = $this->parse($cookies[0]);

        [$result, $cookies] = $this->call('core.logoff', [], $cookie);
        $this->assertSame(1, $result);
        $this->assertNotSame([], $cookies);
        [$cookie, $attributes] = $this->parse($cookies[array_key_last($cookies)]);
        $this->assertStringEndsWith('=deleted', $cookie);
        $this->assertLessThan(time(), strtotime($attributes['expires']));
        $this->assertSame('/', $attributes['path']);
    }
}
