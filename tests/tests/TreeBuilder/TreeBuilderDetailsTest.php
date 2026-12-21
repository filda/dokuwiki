<?php

namespace dokuwiki\test\Treebuilder;

use dokuwiki\TreeBuilder\AbstractBuilder;
use dokuwiki\TreeBuilder\ControlPageBuilder;
use dokuwiki\TreeBuilder\Node\AbstractNode;
use dokuwiki\TreeBuilder\Node\ExternalLink;
use dokuwiki\TreeBuilder\Node\Top;
use dokuwiki\TreeBuilder\Node\WikiPage;
use dokuwiki\TreeBuilder\Node\WikiStartpage;
use dokuwiki\TreeBuilder\PageTreeBuilder;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Flags, callbacks and node details of the tree builders
 */
class TreeBuilderDetailsTest extends DokuWikiTest
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        foreach (['tree:start', 'tree:aaa', 'tree:zzz', 'tree:sub:start', 'tree:sub:page', 'tree:empty:page'] as $id) {
            saveWikiText($id, 'text', 'create');
        }
        saveWikiText('tree:control', "  * [[tree:aaa|First]]\n  * [[https://example.com|Example]]\n", 'create');
    }

    /**
     * Ids of the tree as a list, in tree order
     *
     * @return list<string>
     */
    private function ids(AbstractBuilder $tree): array
    {
        return array_values(array_map(static fn(AbstractNode $node) => $node->getId(), $tree->getAll()));
    }

    public function testFlags(): void
    {
        $tree = new PageTreeBuilder('tree');
        $tree->addFlag(PageTreeBuilder::FLAG_NO_NS);
        $tree->addFlag(PageTreeBuilder::FLAG_SELF_TOP);

        $this->assertTrue($tree->hasFlag(PageTreeBuilder::FLAG_NO_NS));
        $this->assertTrue($tree->hasFlag(PageTreeBuilder::FLAG_SELF_TOP));
        $this->assertTrue($tree->hasFlag(PageTreeBuilder::FLAG_NO_NS | PageTreeBuilder::FLAG_SELF_TOP));
        $this->assertFalse($tree->hasNotFlag(PageTreeBuilder::FLAG_NO_NS));
        $this->assertTrue($tree->hasNotFlag(PageTreeBuilder::FLAG_NO_PAGES));

        $tree->removeFlag(PageTreeBuilder::FLAG_NO_NS);
        $this->assertFalse($tree->hasFlag(PageTreeBuilder::FLAG_NO_NS));
        $this->assertTrue($tree->hasFlag(PageTreeBuilder::FLAG_SELF_TOP));
        $this->assertTrue($tree->hasNotFlag(PageTreeBuilder::FLAG_NO_PAGES));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function accessorProvider(): array
    {
        return [
            'getTop' => ['getTop'],
            'getAll' => ['getAll'],
            'getLeaves' => ['getLeaves'],
            'getBranches' => ['getBranches'],
        ];
    }

    #[DataProvider('accessorProvider')]
    public function testAccessorsNeedGenerate(string $method): void
    {
        $tree = new PageTreeBuilder('tree');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('need to call generate() first');
        $tree->$method();
    }

    public function testTop(): void
    {
        $top = new Top();

        $this->assertSame('', $top->getId());
        $this->assertSame('', $top->getTitle());
        $this->assertSame([], $top->getSiblings());
        $this->assertSame([], $top->getParents());
        $this->assertSame('', $top->getHtmlLink());
    }

    public function testAddChildSetsTheParent(): void
    {
        $parent = new WikiPage('tree:aaa', null);
        $child = new WikiPage('tree:zzz', null);
        $parent->addChild($child);

        $this->assertSame($parent, $child->getParent());
        $this->assertSame([$child], $parent->getChildren());
    }

    public function testNodeProcessorSeesTheParent(): void
    {
        $parents = [];
        $tree = new PageTreeBuilder('tree');
        $tree->setNodeProcessor(static function (AbstractNode $node) use (&$parents) {
            $parents[$node->getId()] = $node->getParent()?->getId();
            return $node;
        });
        $tree->generate();

        $this->assertSame('', $parents['tree:aaa']);
        $this->assertSame('tree:sub', $parents['tree:sub:page']);
    }

    public function testRecursionDepth(): void
    {
        $depths = [];
        $tree = new PageTreeBuilder('', -1);
        $tree->setRecursionDecision(static function (AbstractNode $node, int $depth) use (&$depths) {
            $depths[$node->getId()] = $depth;
            return true;
        });
        $tree->generate();

        $this->assertSame(0, $depths['tree']);
        $this->assertSame(1, $depths['tree:sub']);
    }

    public function testSelfTopAsksTheRecursionDecision(): void
    {
        $seen = [];
        $tree = new PageTreeBuilder('tree');
        $tree->addFlag(PageTreeBuilder::FLAG_SELF_TOP);
        $tree->setRecursionDecision(static function (AbstractNode $node, int $depth) use (&$seen) {
            $seen[] = [$node->getId(), $depth, $node->getParent() instanceof Top];
            return false;
        });
        $tree->generate();

        $this->assertSame([['tree', 0, true]], $seen);
        $this->assertSame(['tree'], $this->ids($tree));
    }

    public function testNamespacesAsStartpages(): void
    {
        $tree = new PageTreeBuilder('tree');
        $tree->addFlag(PageTreeBuilder::FLAG_NS_AS_STARTPAGE);
        $tree->generate();

        $all = $tree->getAll();
        // the startpage of the tree itself is skipped, pages sorted after it are not
        $this->assertSame(
            [
                'tree:empty:start', 'tree:empty:page', 'tree:sub:start', 'tree:sub:page',
                'tree:aaa', 'tree:control', 'tree:zzz',
            ],
            array_keys($all)
        );
        $this->assertInstanceOf(WikiStartpage::class, $all['tree:sub:start']);
        $this->assertSame('tree:sub', $all['tree:sub:start']->getNs());
        $this->assertSame('sub', $all['tree:sub:start']->getTitle());
    }

    /**
     * The flag is meant to keep hidden pages, but it does the opposite
     */
    public function testHiddenPagesFlagIsInverted(): void
    {
        global $conf;
        $conf['hidepages'] = '^:tree:zzz$|^:tree:sub$';

        $tree = new PageTreeBuilder('tree');
        $tree->generate();
        // upstream bug: hidden pages are listed without FLAG_KEEP_HIDDEN
        $this->assertContains('tree:zzz', $this->ids($tree));
        $this->assertContains('tree:sub:page', $this->ids($tree));

        $tree = new PageTreeBuilder('tree');
        $tree->addFlag(PageTreeBuilder::FLAG_KEEP_HIDDEN);
        $tree->generate();
        $this->assertNotContains('tree:zzz', $this->ids($tree));
        $this->assertNotContains('tree:sub', $this->ids($tree));
        $this->assertNotContains('tree:sub:page', $this->ids($tree));
        $this->assertContains('tree:aaa', $this->ids($tree));
    }

    public function testControlPageTitles(): void
    {
        $parents = [];
        $control = new ControlPageBuilder('tree:control');
        $control->setNodeProcessor(static function (AbstractNode $node) use (&$parents) {
            $parents[] = $node->getParent();
            return $node;
        });
        $control->generate();

        $nodes = array_values($control->getAll());
        $this->assertInstanceOf(WikiPage::class, $nodes[0]);
        $this->assertSame('tree:aaa', $nodes[0]->getId());
        $this->assertSame('First', $nodes[0]->getTitle());
        $this->assertInstanceOf(ExternalLink::class, $nodes[1]);
        $this->assertSame('https://example.com', $nodes[1]->getId());
        $this->assertSame('Example', $nodes[1]->getTitle());
        $this->assertSame([$control->getTop(), $control->getTop()], $parents);
    }
}
