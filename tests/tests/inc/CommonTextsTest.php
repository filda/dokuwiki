<?php

use dokuwiki\test\mock\AuthRecordingPlugin;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Small helpers for links and texts in inc/common.php
 */
class CommonTextsTest extends DokuWikiTest
{
    public function testHscReplacesInvalidBytes(): void
    {
        $this->assertSame('&lt;a b=&quot;&#039;&quot;&gt;&amp;', hsc('<a b="\'">&'));
        $this->assertSame("a\u{FFFD}b", hsc("a\xFFb"));
    }

    public function testSexplodeFillsTheMissingParts(): void
    {
        $this->assertSame(['a', 'b:c'], sexplode(':', 'a:b:c', 2));
        $this->assertSame(['a', null, null], sexplode(':', 'a', 3));
        $this->assertSame(['a', ''], sexplode(':', 'a', 2, ''));
    }

    public function testBlankChangesNothing(): void
    {
        $data = ['zero' => '0', 'space' => ' '];

        $this->assertFalse(blank($data['zero']));
        $this->assertFalse(blank($data['space']));
        $this->assertTrue(blank($data['space'], true));
        $this->assertSame(['zero' => '0', 'space' => ' '], $data);
    }

    public function testStripctl(): void
    {
        $this->assertSame('abc', stripctl("a\r\nb\0\tc"));
    }

    public function testFormTextUsesWindowsLineEnds(): void
    {
        $this->assertSame("a\r\n&lt;b&gt;", formText("a\n<b>"));
    }

    public function testUnslashAndQuote(): void
    {
        $this->assertSame("it's", unslash("it\\'s"));
        $this->assertSame('a"b\\\'', unslash('a\\"b\\\'', '"'));
        $this->assertSame('a\\/b\\.c', preg_quote_cb('a/b.c'));
    }

    public function testBuildAttributes(): void
    {
        $attributes = ['class' => 'a"b', '_private' => 'x', 'title' => '', 'id' => 'c'];

        $this->assertSame('class="a&quot;b" title="" id="c"', buildAttributes($attributes));
        $this->assertSame('class="a&quot;b" id="c"', buildAttributes($attributes, true));
    }

    public function testBuildUrlParams(): void
    {
        $this->assertSame('a=b%20c&amp;d%5B0%5D=e', buildURLparams(['a' => 'b c', 'd' => ['e'], 'f' => null]));
        $this->assertSame('a=1&b=2', buildURLparams(['a' => 1, 'b' => 2], '&'));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function fileSizeProvider(): array
    {
        return [
            'bytes' => [1023, "1023\u{A0}B"],
            'kilobytes' => [1536, "1.5\u{A0}KB"],
            'megabytes' => [5 * 1024 * 1024, "5\u{A0}MB"],
            'gigabytes are the largest unit' => [2048 * 1024 * 1024 * 1024, "2048\u{A0}GB"],
        ];
    }

    #[DataProvider('fileSizeProvider')]
    public function testFilesizeH(int $size, string $expected): void
    {
        $this->assertSame($expected, filesize_h($size));
    }

    public function testFilesizeHRoundsToTheGivenDecimals(): void
    {
        $this->assertSame("1.21\u{A0}KB", filesize_h(1234, 2));
    }

    public function testLinkIsInterwiki(): void
    {
        $this->assertTrue(link_isinterwiki('doku>interwiki'));
        $this->assertTrue(link_isinterwiki('wp.cs>Wiki'));
        $this->assertFalse(link_isinterwiki('ns:page'));
        $this->assertFalse(link_isinterwiki('a b>c'));
    }

    public function testScript(): void
    {
        $this->assertSame(DOKU_BASE . DOKU_SCRIPT, script());
    }

    /**
     * @return array<string, array{int, string, string}>
     */
    public static function idfilterProvider(): array
    {
        return [
            'parameter' => [0, 'ns:%C4%8D%20a', 'ns:č a'],
            'rewritten path' => [1, 'ns/%C4%8D%20a', 'ns/č a'],
        ];
    }

    #[DataProvider('idfilterProvider')]
    public function testIdfilter(int $rewrite, string $encoded, string $plain): void
    {
        global $conf;
        $conf['useslash'] = 1;
        $conf['userewrite'] = $rewrite;

        $this->assertSame($encoded, idfilter('ns:č a'));
        $this->assertSame($plain, idfilter('ns:č a', false));
    }

    public function testUserlinkToAnExistingUserPage(): void
    {
        global $auth, $conf;
        $auth = new AuthRecordingPlugin();
        $conf['showuseras'] = 'username_link';
        io_saveFile(wikiFN('user:jane'), 'my page');

        $link = userlink('jane');
        unlink(wikiFN('user:jane'));

        $this->assertStringContainsString('interwiki iw_user wikilink1', $link);
        $this->assertStringNotContainsString('nofollow', $link);
    }
}
