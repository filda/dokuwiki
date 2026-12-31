<?php

namespace dokuwiki\test\inc;

use dokuwiki\Extension\Event;
use dokuwiki\test\mock\CliScript;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Encryption, hashes, generated passwords and encoded names
 */
class AuthSecretsTest extends DokuWikiTest
{
    use MessageCollector;

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function providePlainTexts(): array
    {
        return [
            'empty' => ['', 32],
            'short' => ['secret', 32],
            'one block' => [str_repeat('x', 16), 48],
            'binary' => ["\0\xff\n\x10", 32],
        ];
    }

    #[DataProvider('providePlainTexts')]
    public function testEncrypt(string $text, int $length): void
    {
        $encrypted = auth_encrypt($text, 'key');

        $this->assertSame($length, strlen($encrypted));
        $this->assertSame($text, auth_decrypt($encrypted, 'key'));
    }

    public function testEncryptIsDifferentEveryTime(): void
    {
        $first = auth_encrypt('secret', 'key');
        $second = auth_encrypt('secret', 'key');

        $this->assertNotSame(substr($first, 0, 16), substr($second, 0, 16));
        $this->assertNotSame(substr($first, 16), substr($second, 16));
    }

    public function testDecryptDamagedText(): void
    {
        $this->expectLogMessage('BadDecryptionException');

        $this->assertNull(auth_decrypt(str_repeat('a', 32), 'key'));
    }

    public function testRandomBytes(): void
    {
        $this->assertSame(20, strlen(auth_randombytes(20)));
        $this->assertNotSame(auth_randombytes(20), auth_randombytes(20));
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function provideBrowsers(): array
    {
        $ip4 = 'fe2315dc0fac813b8e58307c6e2f3928f1729f7fad3cb467e748d90a5458c3c3';
        $ip6 = 'ee4168ef93627b33bcf7bf2552bb556bbc0fe5658d05ff706a87d7555796b7be';
        return [
            'IPv4' => ['UA', 'cs', '1.2.3.4', $ip4],
            'IPv4 of the same network' => ['UA', 'cs', '1.2.9.9', $ip4],
            'IPv6' => ['UA', 'cs', '2001:db8::1', $ip6],
            'IPv6 of the same network' => ['UA', 'cs', '2001:db8::ffff:1', $ip6],
        ];
    }

    #[DataProvider('provideBrowsers')]
    public function testBrowserId(string $agent, string $language, string $ip, string $expected): void
    {
        $_SERVER['HTTP_USER_AGENT'] = $agent;
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = $language;
        $_SERVER['REMOTE_ADDR'] = $ip;

        $this->assertSame($expected, auth_browseruid());

        $_SERVER['HTTP_USER_AGENT'] = 'other';
        $this->assertNotSame($expected, auth_browseruid());
        $_SERVER['HTTP_USER_AGENT'] = $agent;
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'other';
        $this->assertNotSame($expected, auth_browseruid());
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = $language;
        $_SERVER['REMOTE_ADDR'] = '9.9.9.9';
        $this->assertNotSame($expected, auth_browseruid());
    }

    public function testHashPassword(): void
    {
        global $conf;
        $hash = '$1$abcdefgh$cHJi5PXp/ki/ktXzqlk6I1';
        $conf['passcrypt'] = 'ssha';

        $this->assertSame($hash, auth_cryptPassword('secret', 'smd5', 'abcdefgh'));
        $this->assertStringStartsWith('{SSHA}', auth_cryptPassword('secret'));
        $this->assertTrue(auth_verifyPassword('secret', $hash));
        $this->assertFalse(auth_verifyPassword('Secret', $hash));
        $this->assertSame([], $this->messages);
    }

    public function testPluginChangesTheGeneratedPassword(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('AUTH_PASSWORD_GENERATE', 'AFTER', null, function (Event $event) {
            /** @var array{foruser: string, password: string} $data */
            $data = &$event->data;
            $this->assertSame(12, strlen($data['password']));
            $data['password'] = strrev($data['password']) . $data['foruser'];
        });

        $this->assertMatchesRegularExpression('/^\d\d[^a-z\d][a-z]{9}jane$/', auth_pwgen('jane'));
    }

    /**
     * @return array<string, array{string|int|null, bool, string}>
     */
    public static function provideNames(): array
    {
        return [
            'nothing to encode' => ['Jane09', false, 'Jane09'],
            'all special characters' => [
                "\t !\"#$%&'()*+,-./:;<=>?@[\\]^_`{|}~\x7f",
                false,
                '%9%20%21%22%23%24%25%26%27%28%29%2a%2b%2c%2d%2e%2f'
                    . '%3a%3b%3c%3d%3e%3f%40%5b%5c%5d%5e%5f%60%7b%7c%7d%7e%7f',
            ],
            'user wildcard' => ['%USER%', false, '%USER%'],
            'group wildcard' => ['%GROUP%', true, '%GROUP%'],
            'wildcard inside a name' => ['x%USER%', false, 'x%25USER%25'],
            'only the first at sign is kept' => ['@web@team', true, '@web%40team'],
            'name without a group' => ['web team', true, 'web%20team'],
            'number' => [1000, false, '1000'],
            'nothing' => [null, false, ''],
        ];
    }

    #[DataProvider('provideNames')]
    public function testEncodeName(string|int|null $name, bool $skipGroup, string $expected): void
    {
        // @phpstan-ignore argument.type (numeric names arrive as integers from array keys)
        $this->assertSame($expected, auth_nameencode($name, $skipGroup));
    }

    /**
     * The test suite has a fixed salt, so the function runs in its own process
     */
    private function runCookieSalt(string $arguments): string
    {
        $script = self::getTmpDir() . '/cookiesalt.php';
        file_put_contents(
            $script,
            '<?php define("DOKU_INC", ' . var_export(DOKU_INC, true) . '); define("NOSESSION", true);'
            . 'require DOKU_INC . "inc/init.php"; echo auth_cookiesalt(' . $arguments . ');'
        );
        return (new CliScript($script, self::getTmpDir()))->output;
    }

    public function testCookieSalt(): void
    {
        global $conf;
        $old = $conf['metadir'] . '/_htcookiesalt';
        $new = $conf['metadir'] . '/_htcookiesalt2';
        $this->assertFileDoesNotExist($old);
        $this->assertFileDoesNotExist($new);

        $salt = $this->runCookieSalt('');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{128}$/', $salt);
        $this->assertStringEqualsFile($new, $salt);
        $this->assertSame($salt, $this->runCookieSalt('false, true'));
        $this->assertFileDoesNotExist($old);

        // the salt of older versions is used unless a secure one is needed
        file_put_contents($old, 'oldsalt');
        $this->assertSame('oldsalt', $this->runCookieSalt(''));
        $this->assertSame($salt, $this->runCookieSalt('false, true'));

        file_put_contents($new, '');
        $this->assertNotSame($salt, $this->runCookieSalt('false, true'));

        unlink($old);
        unlink($new);
    }
}
