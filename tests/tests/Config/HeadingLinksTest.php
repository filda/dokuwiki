<?php

namespace dokuwiki\test\Config;

use dokuwiki\Config\HeadingLinks;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class HeadingLinksTest extends DokuWikiTest
{
    /**
     * @return array<string, array{mixed, bool, bool}>
     */
    public static function provideSettings(): array
    {
        return [
            'off' => [0, false, false],
            'off as a string' => ['0', false, false],
            'empty' => ['', false, false],
            'on' => [1, true, true],
            'on as a string' => ['1', true, true],
            'content' => ['content', true, false],
            'navigation' => ['navigation', false, true],
            'true' => [true, true, false],
        ];
    }

    #[DataProvider('provideSettings')]
    public function testIsEnabled(mixed $setting, bool $content, bool $navigation): void
    {
        $links = new HeadingLinks($setting);

        $this->assertSame($content, $links->isEnabled('content'));
        $this->assertSame($navigation, $links->isEnabled('navigation'));
        $this->assertFalse($links->isEnabled('other'));
    }

    public function testFromConfig(): void
    {
        global $conf;
        $conf['useheading'] = 'navigation';
        $this->assertTrue(HeadingLinks::fromConfig()->isEnabled('navigation'));
        $this->assertTrue(useHeading('navigation'));
        $this->assertFalse(useHeading('content'));

        unset($conf['useheading']);
        $this->assertFalse(HeadingLinks::fromConfig()->isEnabled('navigation'));
    }
}
