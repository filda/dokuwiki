<?php

namespace dokuwiki\test\Config;

use dokuwiki\Config\Obfuscation;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class ObfuscationTest extends DokuWikiTest
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideCodes(): array
    {
        return [
            'plain' => ['plain', 'sëcret'],
            'base64' => ['base64', '<b>c8OrY3JldA=='],
            'uuencode' => ['uuencode', "<u>'<\\.K8W)E=```\n`\n"],
            'unknown' => ['rot13', 'sëcret'],
        ];
    }

    #[DataProvider('provideCodes')]
    public function testEncodeAndDecode(string $code, string $encoded): void
    {
        $this->assertSame($encoded, Obfuscation::encode('sëcret', $code));
        $this->assertSame('sëcret', Obfuscation::decode($encoded));
    }

    public function testDecodeShortText(): void
    {
        $this->assertSame('', Obfuscation::decode(''));
        $this->assertSame('<b', Obfuscation::decode('<b'));
    }
}
