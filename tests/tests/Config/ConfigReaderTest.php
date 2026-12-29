<?php

namespace dokuwiki\test\Config;

use dokuwiki\Config\ConfigReader;
use DokuWikiTest;
use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;

class ConfigReaderTest extends DokuWikiTest
{
    private string $file;

    public function setUp(): void
    {
        parent::setUp();
        $this->file = TMP_DIR . '/configreader.conf';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->file)) {
            unlink($this->file);
        }
        parent::tearDown();
    }

    /**
     * @return array<string, array{string[], array<string, string>}>
     */
    public static function provideLines(): array
    {
        return [
            'key and value' => [["key value\n"], ['key' => 'value']],
            'more spaces' => [["  key \t some  value \n"], ['key' => 'some  value']],
            'without a value' => [["key\n"], ['key' => '']],
            'empty line' => [["\n", "  \n"], []],
            'byte order mark' => [["\xef\xbb\xbfkey value\n"], ['key' => 'value']],
            'comments' => [["# comment\n", "key value # comment\n"], ['key' => 'value']],
            'escaped comment' => [["key a\\#b # comment\n"], ['key' => 'a#b']],
            'entity' => [["key &#8482;\n"], ['key' => '&#8482;']],
            'last value wins' => [["key a\n", "key b\n"], ['key' => 'b']],
        ];
    }

    /**
     * @param string[] $lines
     * @param array<string, string> $expected
     */
    #[DataProvider('provideLines')]
    public function testParseLines(array $lines, array $expected): void
    {
        $this->assertSame($expected, ConfigReader::parseLines($lines));
    }

    public function testParseLinesLowerCase(): void
    {
        $lines = ["Key Value\n", "KEY Other\n"];

        $this->assertSame(['Key' => 'Value', 'KEY' => 'Other'], ConfigReader::parseLines($lines));
        $this->assertSame(['key' => 'Other'], ConfigReader::parseLines($lines, true));
    }

    public function testReadHash(): void
    {
        file_put_contents($this->file, "One 1\nTwo 2\n");

        $this->assertSame(['One' => '1', 'Two' => '2'], ConfigReader::readHash($this->file));
        $this->assertSame(['one' => '1', 'two' => '2'], ConfigReader::readHash($this->file, true));
    }

    public function testReadHashWithoutContent(): void
    {
        $this->assertSame([], ConfigReader::readHash($this->file . '.missing'));
        touch($this->file);
        $this->assertSame([], ConfigReader::readHash($this->file));
    }

    public function testReadJson(): void
    {
        file_put_contents($this->file, '{"a": {"b": [1, 2]}}');
        $this->assertSame(['a' => ['b' => [1, 2]]], ConfigReader::readJson($this->file));

        file_put_contents($this->file, 'null');
        $this->assertSame([], ConfigReader::readJson($this->file));
    }

    public function testReadBrokenJson(): void
    {
        file_put_contents($this->file, '{"a": ');

        $this->expectException(JsonException::class);
        ConfigReader::readJson($this->file);
    }

    public function testMergeWithRemoval(): void
    {
        $this->assertSame(
            ['a', 'c', 'd'],
            ConfigReader::mergeWithRemoval(['a', 'b', 'c'], ["!b\n", "!unknown\n", " d \n"])
        );
        $this->assertSame([], ConfigReader::mergeWithRemoval(['a'], ['!a']));
        $this->assertSame(['a'], ConfigReader::mergeWithRemoval([], ['!a', 'a']));
    }
}
