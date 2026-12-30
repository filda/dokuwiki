<?php

namespace dokuwiki\test\File;

use dokuwiki\File\PageCollector;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class PageCollectorTest extends DokuWikiTest
{
    use MessageCollector;

    private string $base;

    public function setUp(): void
    {
        global $conf;
        parent::setUp();
        $this->base = $conf['datadir'];
        io_saveFile($this->base . '/collect/page.txt', "====== Heading ======\n");
        io_saveFile($this->base . '/collect/Upper.txt', 'x');
        io_saveFile($this->base . '/collect/file.ext', 'x');
        io_saveFile($this->base . '/secret/page.txt', 'x');
    }

    private function collector(bool $sneakyIndex = false): PageCollector
    {
        return new PageCollector(
            static fn(string $id): int => str_starts_with($id, 'secret') ? AUTH_NONE : AUTH_READ,
            $sneakyIndex
        );
    }

    /**
     * @return mixed[] what the method returned and what it found
     */
    private function collect(string $method, string $file, string $type, mixed ...$opts): array
    {
        $data = [];
        $return = $this->collector()->$method($data, $this->base, $file, $type, 1, $opts);
        return [$return, array_column($data, 'id')];
    }

    /**
     * @return array<string, array{string, string, string, mixed[], bool, string[]}>
     */
    public static function provideCalls(): array
    {
        $page = '/collect/page.txt';
        $secret = '/secret/page.txt';
        $file = '/collect/file.ext';
        $all = ['listfiles' => true, 'listdirs' => true];

        return [
            'list: directory' => ['listNamespace', '/collect', 'd', [], false, []],
            'list: page' => ['listNamespace', $page, 'f', [], false, ['collect:page']],
            'list: other file' => ['listNamespace', $file, 'f', [], false, []],
            'list: forbidden' => ['listNamespace', $secret, 'f', [], false, []],

            'name: directory' => ['nameContains', '/collect', 'd', ['query' => 'coll'], true, []],
            'name: page' => ['nameContains', $page, 'f', ['query' => 'pag'], true, ['collect:page']],
            'name: other page' => ['nameContains', $page, 'f', ['query' => 'other'], true, []],
            'name: without a query' => ['nameContains', $page, 'f', [], true, []],
            'name: other file' => ['nameContains', $file, 'f', ['query' => 'file'], true, []],
            'name: forbidden' => ['nameContains', $secret, 'f', ['query' => 'pag'], false, []],

            'all: directory' => ['allPages', '/collect', 'd', [], true, []],
            'all: directory at the depth' => ['allPages', '/collect', 'd', ['depth' => 1], false, []],
            'all: directory above the depth' => ['allPages', '/collect', 'd', ['depth' => 2], true, []],
            'all: page' => ['allPages', $page, 'f', [], true, ['collect:page']],
            'all: page at the depth' => ['allPages', $page, 'f', ['depth' => 2], true, ['collect:page']],
            'all: page below the depth' => ['allPages', $page, 'f', ['depth' => 1], false, []],
            'all: other file' => ['allPages', $file, 'f', [], true, []],
            'all: forbidden' => ['allPages', $secret, 'f', [], false, []],
            'all: without ACL' => ['allPages', $secret, 'f', ['skipacl' => true], true, ['secret:page']],

            'namespaces: directory' => ['namespaces', '/collect', 'd', [], true, ['collect']],
            'namespaces: page' => ['namespaces', $page, 'f', [], true, []],

            'universal: nothing' => ['universal', $page, 'f', [], true, []],
            'universal: page' => ['universal', $page, 'f', $all, true, ['collect:page']],
            'universal: with extension' => [
                'universal', $page, 'f', $all + ['keeptxt' => true], true, ['collect:page.txt'],
            ],
            'universal: file' => ['universal', $file, 'f', $all, true, ['collect:file.ext']],
            'universal: pages only' => ['universal', $file, 'f', $all + ['pagesonly' => true], true, []],
            'universal: forbidden' => ['universal', $secret, 'f', $all, true, []],
            'universal: without ACL' => ['universal', $secret, 'f', $all + ['skipacl' => true], true, ['secret:page']],
            'universal: file match' => [
                'universal', $page, 'f', $all + ['filematch' => 't\/page'], true, ['collect:page'],
            ],
            'universal: no file match' => ['universal', $page, 'f', $all + ['filematch' => '^page'], true, []],
            'universal: ID match' => ['universal', $page, 'f', $all + ['idmatch' => 't:page$'], true, ['collect:page']],
            'universal: no ID match' => ['universal', $page, 'f', $all + ['idmatch' => 'txt'], true, []],
            'universal: invalid name' => ['universal', '/collect/Upper.txt', 'f', $all, false, []],

            'universal: directory' => ['universal', '/collect', 'd', $all, true, ['collect']],
            'universal: hidden directory' => ['universal', '/collect', 'd', [], true, []],
            'universal: directory at the depth' => [
                'universal', '/collect', 'd', $all + ['depth' => 1], false, ['collect'],
            ],
            'universal: directory above the depth' => [
                'universal', '/collect', 'd', $all + ['depth' => 2], true, ['collect'],
            ],
            'universal: no recursion match' => ['universal', '/collect', 'd', $all + ['recmatch' => 'x'], false, []],
            'universal: no directory match' => ['universal', '/collect', 'd', $all + ['dirmatch' => 'x'], true, []],
            'universal: namespace match' => ['universal', '/a/b', 'd', $all + ['nsmatch' => '^a$'], true, ['a:b']],
            'universal: no namespace match' => ['universal', '/a/b', 'd', $all + ['nsmatch' => 'b'], true, []],
            'universal: forbidden directory' => ['universal', '/secret', 'd', $all, true, ['secret']],
            'universal: sneaky' => ['universal', '/secret', 'd', $all + ['sneakyacl' => true], false, []],
        ];
    }

    /**
     * @param mixed[] $opts
     * @param string[] $ids
     */
    #[DataProvider('provideCalls')]
    public function testCollect(string $method, string $file, string $type, array $opts, bool $return, array $ids): void
    {
        $this->assertSame([$return, $ids], $this->collect($method, $file, $type, ...$opts));
    }

    public function testAllPagesItem(): void
    {
        $data = [];
        $this->collector()->allPages($data, $this->base, '/collect/page.txt', 'f', 1, ['hash' => true]);
        $time = filemtime($this->base . '/collect/page.txt');

        $this->assertSame([[
            'id' => 'collect:page',
            'rev' => $time,
            'mtime' => $time,
            'size' => 22,
            'hash' => 'aaff7ecae23365760a8a1b9d37fda916',
        ]], $data);
    }

    public function testUniversalItem(): void
    {
        p_get_metadata('collect:page', 'title', METADATA_RENDER_USING_CACHE);
        $data = [];
        $this->collector()->universal($data, $this->base, '/collect/page.txt', 'f', 3, [
            'listfiles' => true, 'meta' => true, 'hash' => true, 'firsthead' => true,
        ]);
        $time = filemtime($this->base . '/collect/page.txt');

        $this->assertSame([[
            'id' => 'collect:page',
            'ns' => 'collect',
            'perm' => AUTH_READ,
            'type' => 'f',
            'level' => 3,
            'open' => true,
            'file' => 'page.txt',
            'size' => 22,
            'mtime' => $time,
            'rev' => $time,
            'writable' => true,
            'executable' => false,
            'hash' => '770631bdc87d8d9b35ac2f2f104cc64a',
            'title' => 'Heading',
        ]], $data);
    }

    public function testInvalidNameMessage(): void
    {
        $this->collectMessages();
        $this->collect('universal', '/collect/Upper.txt', 'f', showmsg: true);

        $this->assertSame(
            ['collect:Upper is not a valid file name for DokuWiki - skipped'],
            $this->messages
        );
    }

    public function testHiddenPages(): void
    {
        global $conf;
        $conf['hidepages'] = 'collect:page';

        $this->assertSame([true, []], $this->collect('universal', '/collect/page.txt', 'f', listfiles: true));
        $this->assertSame(
            [true, ['collect:page']],
            $this->collect('universal', '/collect/page.txt', 'f', listfiles: true, showhidden: true)
        );
    }

    public function testIndex(): void
    {
        $this->assertSame([true, ['collect']], $this->collect('index', '/collect', 'd', ns: 'collect/sub'));
        $this->assertSame([false, ['collect']], $this->collect('index', '/collect', 'd', ns: 'other'));
        $this->assertSame([true, ['collect:page']], $this->collect('index', '/collect/page.txt', 'f'));
        $this->assertSame([true, []], $this->collect('index', '/collect/page.txt', 'f', nofiles: true));

        $data = [];
        $this->assertFalse($this->collector()->index($data, $this->base, '/secret', 'd', 1, []));
        $this->assertCount(1, $data);
        $this->assertFalse($this->collector(true)->index($data, $this->base, '/secret', 'd', 1, []));
        $this->assertCount(1, $data);
    }

    public function testGlobalFunctions(): void
    {
        $expected = [
            'search_index' => ['collect:page'],
            'search_namespaces' => [],
            'search_list' => ['collect:page', 'collect:Upper'],
            'search_pagename' => [],
            'search_allpages' => ['collect:page', 'collect:Upper'],
            'search_universal' => [],
        ];
        foreach ($expected as $function => $ids) {
            $data = [];
            search($data, $this->base, $function, null, 'collect');
            $this->assertSame($ids, array_column($data, 'id'), $function);
        }
    }

    public function testSortByCount(): void
    {
        $data = [['id' => 'b', 'count' => 1], ['id' => 'a', 'count' => 1], ['id' => 'c', 'count' => 5]];
        usort($data, sort_search_fulltext(...));

        $this->assertSame(['c', 'a', 'b'], array_column($data, 'id'));
    }
}
