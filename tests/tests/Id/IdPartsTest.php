<?php

namespace dokuwiki\test\Id;

use dokuwiki\Id\IdParts;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class IdPartsTest extends DokuWikiTest
{
    /**
     * @return array<string, array{string, string|false, string, string|false, string}>
     */
    public static function provideIds(): array
    {
        return [
            'root' => ['page', false, 'page', false, 'page'],
            'namespace' => ['a:b:page', 'a:b', 'page', 'b', 'page'],
            'start page' => ['a:b:home', 'a:b', 'home', 'b', 'b'],
            'start page in the root' => ['home', false, 'home', false, 'home'],
            'trailing colon' => ['a:b:', 'a:b', '', 'b', 'b'],
            'empty' => ['', false, '', false, 'home'],
            'leading colon' => [':home', '', 'home', '', 'home'],
        ];
    }

    #[DataProvider('provideIds')]
    public function testParts(
        string $id,
        string|false $namespace,
        string $name,
        string|false $current,
        string $nameOrNamespace
    ): void {
        $this->assertSame($namespace, IdParts::getNamespace($id));
        $this->assertSame($name, IdParts::getName($id));
        $this->assertSame($current, IdParts::getCurrentNamespace($id));
        $this->assertSame($nameOrNamespace, IdParts::getNameOrNamespace($id, 'home'));
    }

    public function testFormat(): void
    {
        $this->assertSame('*', IdParts::format(''));
        $this->assertSame('*', IdParts::format(':'));
        $this->assertSame('a:*', IdParts::format('a:'));
        $this->assertSame('a:&lt;b&gt;', IdParts::format('a:<b>'));
    }
}
