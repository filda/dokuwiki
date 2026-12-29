<?php

namespace dokuwiki\test\Config;

use dokuwiki\Config\ConfigCascade;
use dokuwiki\Config\ConfigLists;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class ConfigListsTest extends DokuWikiTest
{
    private string $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = TMP_DIR . '/lists/';
        io_mkdir_p($this->dir);
    }

    protected function tearDown(): void
    {
        io_rmdir($this->dir, true);
        parent::tearDown();
    }

    private function lists(string $type, string $default, string $local): ConfigLists
    {
        file_put_contents($this->dir . 'default.conf', $default);
        file_put_contents($this->dir . 'local.conf', $local);

        return new ConfigLists(new ConfigCascade([
            $type => ['default' => [$this->dir . 'default.conf'], 'local' => [$this->dir . 'local.conf']],
        ]), 'https://wiki.example/');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideHashes(): array
    {
        return ['acronyms' => ['acronyms'], 'smileys' => ['smileys'], 'entities' => ['entities']];
    }

    #[DataProvider('provideHashes')]
    public function testHashes(string $type): void
    {
        $lists = $this->lists($type, "Aa first\nBb second\nCc third\n", "Bb\nCc 0\nDd local value\n");

        $this->assertSame(['Aa' => 'first', 'Cc' => '0', 'Dd' => 'local value'], $lists->$type());
    }

    public function testInterwiki(): void
    {
        $lists = $this->lists('interwiki', "Wiki https://a.example/\nOld https://b.example/\n", "old\nthis x\n");

        $this->assertSame(
            ['wiki' => 'https://a.example/', 'this' => 'https://wiki.example/{NAME}'],
            $lists->interwiki()
        );
    }

    public function testWordblocks(): void
    {
        $lists = $this->lists('wordblock', "one\ntwo\nthree\n", "!two\nfour\n");

        $this->assertSame(['one', 'three', 'four'], $lists->wordblocks());
    }

    public function testSchemes(): void
    {
        $lists = $this->lists('scheme', "# comment\nhttp\n\n gopher \n  #x\nftp\n", "!gopher\nirc\n");

        $this->assertSame(['http', 'ftp', 'irc'], array_values($lists->schemes()));
    }

    public function testFromConfig(): void
    {
        $lists = ConfigLists::fromConfig();

        $this->assertSame(getAcronyms(), $lists->acronyms());
        $this->assertSame(getSmileys(), $lists->smileys());
        $this->assertSame(getEntities(), $lists->entities());
        $this->assertSame(getInterwiki(), $lists->interwiki());
        $this->assertSame(getWordblocks(), $lists->wordblocks());
        $this->assertSame(getSchemes(), $lists->schemes());

        $this->assertStringEndsWith('/{NAME}', $lists->interwiki()['this']);
        $this->assertContains('https', $lists->schemes());
    }
}
