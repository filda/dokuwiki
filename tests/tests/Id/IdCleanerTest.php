<?php

namespace dokuwiki\test\Id;

use dokuwiki\Id\IdCleaner;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class IdCleanerTest extends DokuWikiTest
{
    /**
     * @return array<string, array{IdCleaner, string, string}>
     */
    public static function provideSettings(): array
    {
        return [
            'default' => [new IdCleaner('_'), ' Wiki:My  Page! ', 'wiki:my_page'],
            'separator' => [new IdCleaner('-'), 'My  Page__a/b', 'my-page__a-b'],
            'slash' => [new IdCleaner('_', true), 'a/b;c', 'a:b:c'],
            'accents removed' => [new IdCleaner('_'), 'Žluťoučký', 'zlutoucky'],
            'accents kept' => [new IdCleaner('_', false, 0), 'Žluťoučký', 'žluťoučký'],
            'not romanized' => [new IdCleaner('_'), 'Привет', 'привет'],
            'romanized' => [new IdCleaner('_', false, 2), 'Привет', 'privet'],
            'separators around namespaces' => [new IdCleaner('_'), ':._a-:-b._:', 'a:b'],
        ];
    }

    #[DataProvider('provideSettings')]
    public function testClean(IdCleaner $cleaner, string $id, string $expected): void
    {
        $this->assertSame($expected, $cleaner->clean($id));
    }

    public function testAscii(): void
    {
        $this->assertSame('privet', (new IdCleaner('_', false, 0))->clean('Привет', true));
        $this->assertSame('a', (new IdCleaner('_', false, 0))->clean('a:日本', true));
    }

    private function cleanWithSeparator(string $separator): string
    {
        global $conf;
        $conf['sepchar'] = $separator;
        return cleanID('a  b', true);
    }

    public function testChangedSeparator(): void
    {
        $this->assertSame('a_b', $this->cleanWithSeparator('_'));
        $this->assertSame('a-b', $this->cleanWithSeparator('-'));
    }
}
