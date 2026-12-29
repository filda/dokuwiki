<?php

namespace dokuwiki\test\Config;

use dokuwiki\Config\MimeTypes;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class MimeTypesTest extends DokuWikiTest
{
    /**
     * @return array<string, array{string, array{string|false, string|false, bool}}>
     */
    public static function provideFiles(): array
    {
        return [
            'shown' => ['wiki:a.png', ['png', 'image/png', false]],
            'downloaded' => ['a.zip', ['zip', 'application/zip', true]],
            'upper case' => ['A.PNG', ['png', 'image/png', false]],
            'last extension' => ['a.zip.png', ['png', 'image/png', false]],
            'numeric extension' => ['a.123', ['123', 'application/x-123', false]],
            'without an extension' => ['png', [false, false, false]],
        ];
    }

    /**
     * @param array{string|false, string|false, bool} $expected
     */
    #[DataProvider('provideFiles')]
    public function testDetect(string $file, array $expected): void
    {
        $types = new MimeTypes(['png' => 'image/png', 'zip' => '!application/zip', '123' => 'application/x-123']);

        $this->assertSame($expected, $types->detect($file));
        $this->assertSame($expected, $types->detect($file, false));
    }

    public function testDetectUnknown(): void
    {
        $types = new MimeTypes([]);

        $this->assertSame([false, false, false], $types->detect('a.XyZ'));
        $this->assertSame(['xyz', 'application/octet-stream', true], $types->detect('a.XyZ', false));
        $this->assertSame(['', 'application/octet-stream', true], $types->detect('a.', false));
    }

    public function testFromConfig(): void
    {
        global $config_cascade;
        $this->assertSame(getMimeTypes(), MimeTypes::fromConfig()->getAll());
        $this->assertSame(['png', 'image/png', false], mimetype('a.png'));

        $file = TMP_DIR . '/mime.conf';
        file_put_contents($file, "png\nfoo !x/foo\n");
        $config_cascade['mime']['local'] = [$file];
        $types = MimeTypes::fromConfig();
        unlink($file);

        $this->assertArrayNotHasKey('png', $types->getAll());
        $this->assertSame(['foo', 'x/foo', true], $types->detect('a.foo'));
    }
}
