<?php

namespace dokuwiki\test\File;

use dokuwiki\File\FileNameEncoder;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class FileNameEncoderTest extends DokuWikiTest
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideEncodings(): array
    {
        return [
            'none' => ['utf-8', 'a/ž b'],
            'url' => ['url', 'a/%C5%BE+b'],
            'safe' => ['safe', 'a/%9q%0]b'],
        ];
    }

    #[DataProvider('provideEncodings')]
    public function testEncoding(string $encoding, string $encoded): void
    {
        $encoder = new FileNameEncoder($encoding);

        $this->assertSame($encoded, $encoder->encode('a/ž b'));
        $this->assertSame('a/ž b', $encoder->decode($encoded));
    }

    public function testEncodedNames(): void
    {
        $encoder = new FileNameEncoder('url');

        $this->assertSame('a%20b', $encoder->encode('a%20b'));
        $this->assertSame('a%2520b', $encoder->encode('a%20b', false));
    }
}
