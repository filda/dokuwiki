<?php

namespace dokuwiki\test\Auth;

use dokuwiki\Auth\BrowserId;
use dokuwiki\Auth\Cipher;
use dokuwiki\Auth\CookieSalt;
use dokuwiki\Auth\NameEncoder;
use dokuwiki\Auth\PasswordHash;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Damaged texts, the file with the salt and other cases of the classes behind the functions of auth.php
 */
class SecretsTest extends DokuWikiTest
{
    use MessageCollector;

    private string $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
        $this->dir = self::getTmpDir() . '/secrets';
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        \TestUtils::rdelete($this->dir);
        parent::tearDown();
    }

    /**
     * @return array<string, array{int}>
     */
    public static function provideWrongLengths(): array
    {
        return ['empty' => [0], 'part of the IV' => [5], 'only the IV' => [16], 'part of a block' => [20]];
    }

    #[DataProvider('provideWrongLengths')]
    public function testDecryptTextOfWrongLength(int $length): void
    {
        $this->assertNull((new Cipher('key'))->decrypt(str_repeat('a', $length)));
    }

    public function testNewCookieSalt(): void
    {
        $salt = new CookieSalt($this->dir);
        $value = $salt->get();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{128}$/', $value);
        $this->assertStringEqualsFile($this->dir . '/_htcookiesalt2', $value);
        $this->assertSame($value, $salt->get());
        $this->assertSame($value, $salt->get(true));
        $this->assertFileDoesNotExist($this->dir . '/_htcookiesalt');
    }

    public function testCookieSaltOfOlderVersions(): void
    {
        file_put_contents($this->dir . '/_htcookiesalt', 'old');
        $salt = new CookieSalt($this->dir);

        $this->assertSame('old', $salt->get());
        $this->assertFileDoesNotExist($this->dir . '/_htcookiesalt2');
        $this->assertNotSame('old', $salt->get(true));
        $this->assertSame('old', $salt->get());
    }

    public function testEmptyCookieSaltIsReplaced(): void
    {
        file_put_contents($this->dir . '/_htcookiesalt', '');

        $value = (new CookieSalt($this->dir))->get();
        $this->assertSame(128, strlen($value));
        $this->assertStringEqualsFile($this->dir . '/_htcookiesalt', $value);
    }

    public function testBrowserId(): void
    {
        $id = (new BrowserId('UA', 'cs', '10.1.2.3'))->get();

        $this->assertSame(hash('sha256', "UA\ncs\n\x0a\x01"), $id);
        $this->assertSame($id, (new BrowserId('UA', 'cs', '10.1.9.9'))->get());
        $this->assertNotSame($id, (new BrowserId('UA', 'cs', '10.2.2.3'))->get());
    }

    public function testEmptyNameWithoutGroup(): void
    {
        $this->assertSame('', NameEncoder::encode('', true));
        $this->assertSame('@', NameEncoder::encode('@', true));
    }

    public function testUnusableHash(): void
    {
        $hash = PasswordHash::create(null, 'nosuchmethod');

        $this->assertSame(DOKU_UNUSABLE_PASSWORD, $hash);
        $this->assertFalse(PasswordHash::verify(DOKU_UNUSABLE_PASSWORD, $hash));
        $this->assertSame([], $this->messages);
    }

    public function testUnknownHashMethod(): void
    {
        $this->assertFalse(PasswordHash::create('secret', 'nosuchmethod'));
        $this->assertSame(['Unsupported crypt method nosuchmethod'], $this->messages);
    }
}
