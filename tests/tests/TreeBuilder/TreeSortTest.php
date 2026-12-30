<?php

namespace dokuwiki\test\TreeBuilder;

use dokuwiki\TreeBuilder\Node\AbstractNode;
use dokuwiki\TreeBuilder\Node\Top;
use dokuwiki\TreeBuilder\Node\WikiNamespace;
use dokuwiki\TreeBuilder\Node\WikiPage;
use dokuwiki\TreeBuilder\TreeSort;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class TreeSortTest extends DokuWikiTest
{
    /**
     * @return array<string, array{callable, list<AbstractNode>}> comparator and nodes in the expected order
     */
    public static function sortProvider(): array
    {
        return [
            // compared as a whole, a-b would come before a:b
            'id' => [TreeSort::SORT_BY_ID, [
                new WikiPage('a', 'z'),
                new WikiNamespace('a:a:z', 'y'),
                new WikiPage('a:b', 'x'),
                new WikiPage('a-b', 'w'),
                new WikiPage('b', 'v'),
            ]],
            'title' => [TreeSort::SORT_BY_TITLE, [
                new WikiPage('z', 'apple'),
                new WikiPage('y', 'Page 2'),
                new WikiNamespace('x', 'Page 10'),
                new WikiPage('w', 'zebra'),
            ]],
            'namespaces first, then id' => [TreeSort::SORT_BY_NS_FIRST_THEN_ID, [
                new WikiNamespace('m', 'z'),
                new WikiNamespace('z', 'y'),
                new WikiPage('a', 'x'),
                new WikiPage('b', 'w'),
            ]],
            'namespaces first, then title' => [TreeSort::SORT_BY_NS_FIRST_THEN_TITLE, [
                new WikiNamespace('z', 'm'),
                new WikiNamespace('m', 'z'),
                new WikiPage('b', 'a'),
                new WikiPage('a', 'b'),
            ]],
        ];
    }

    /**
     * @param list<AbstractNode> $nodes
     */
    #[DataProvider('sortProvider')]
    public function testSort(callable $comparator, array $nodes): void
    {
        foreach ($nodes as $position => $node) {
            $this->assertSame(0, $comparator($node, $node));
            foreach (array_slice($nodes, $position + 1) as $later) {
                $this->assertLessThan(0, $comparator($node, $later), "$node before $later");
                $this->assertGreaterThan(0, $comparator($later, $node), "$later after $node");
            }
        }
    }

    public function testSortsAllLevelsOfTree(): void
    {
        $namespace = new WikiNamespace('b', null);
        $namespace->addChild(new WikiPage('b:2', null));
        $namespace->addChild(new WikiPage('b:1', null));
        $top = new Top();
        $top->addChild(new WikiPage('a', null));
        $top->addChild($namespace);

        $top->sort(TreeSort::SORT_BY_NS_FIRST_THEN_ID);

        $this->assertSame(['+b', '++b:1', '++b:2', '+a'], array_map(strval(...), $top->getDescendants()));
    }
}
