<?php

namespace dokuwiki\plugin\feedreader\test;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

#[Group('plugin_feedreader')]
#[Group('plugins')]
#[Group('bundled_plugins')]
class SyntaxTest extends \DokuWikiTest
{
    private const MESSAGE = 'This wiki cannot show RSS feeds at the moment';

    #[TestWith([''])]
    #[TestWith([' 5 author date 1h'])]
    public function testShowsMessageAndAddress(string $parameters): void
    {
        $text = 'Foo {{rss>http://example.com/feed' . $parameters . '}} Bar';
        $html = (string) p_render('xhtml', p_get_instructions($text), $info);

        $this->assertMatchesRegularExpression(
            '~<p>\s*Foo\s*</p>\s*<p><em>' . self::MESSAGE . '.*?</em> '
                . '<a href="http://example.com/feed".*?</p>\s*<p>\s*Bar~s',
            $html
        );
    }

    #[TestWith(['FeedParser'])]
    #[TestWith(['dokuwiki\\Feed\\FeedParser'])]
    public function testOtherPluginsGetAnException(string $name): void
    {
        $this->assertTrue(class_exists($name));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(self::MESSAGE);
        (new \ReflectionClass($name))->newInstance();
    }
}
