<?php

namespace dokuwiki\test\Utf8;

use dokuwiki\Utf8\Sort;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Natural order without regard to case, which the collator and the fallback without intl have in common
 */
class SortTest extends DokuWikiTest
{
    private const SORTED = ['a', 'B2', 'b10', 'C'];

    protected function tearDown(): void
    {
        Sort::useIntl(true);
        parent::tearDown();
    }

    private function useIntl(bool $useIntl): void
    {
        if ($useIntl && !class_exists(\Collator::class)) {
            $this->markTestSkipped('The collator needs the "intl" extension');
        }
        Sort::useIntl($useIntl);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testStrcmp(bool $useIntl): void
    {
        $this->useIntl($useIntl);

        $this->assertLessThan(0, Sort::strcmp('B2', 'b10'));
        $this->assertGreaterThan(0, Sort::strcmp('b10', 'B2'));
        $this->assertSame(0, Sort::strcmp('b2', 'b2'));
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testSort(bool $useIntl): void
    {
        $this->useIntl($useIntl);
        $words = ['C', 'b10', 'a', 'B2'];

        $this->assertTrue(Sort::sort($words));
        $this->assertSame(self::SORTED, $words);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testKsort(bool $useIntl): void
    {
        $this->useIntl($useIntl);
        $words = ['C' => 1, 'b10' => 2, 'a' => 3, 'B2' => 4];

        $this->assertTrue(Sort::ksort($words));
        $this->assertSame(['a' => 3, 'B2' => 4, 'b10' => 2, 'C' => 1], $words);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testAsort(bool $useIntl): void
    {
        $this->useIntl($useIntl);
        $words = [1 => 'C', 2 => 'b10', 3 => 'a', 4 => 'B2'];

        $this->assertTrue(Sort::asort($words));
        $this->assertSame([3 => 'a', 4 => 'B2', 2 => 'b10', 1 => 'C'], $words);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testAsortFn(bool $useIntl): void
    {
        $this->useIntl($useIntl);
        // the encoded names would sort the other way round, % is before the letters
        $files = [1 => utf8_encodeFN('žb'), 2 => 'b10', 3 => 'a', 4 => 'B2'];

        $this->assertTrue(Sort::asortFN($files));
        $this->assertSame([3, 4, 2, 1], array_keys($files));
    }
}
