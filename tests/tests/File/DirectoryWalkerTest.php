<?php

namespace dokuwiki\test\File;

use dokuwiki\File\DirectoryWalker;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class DirectoryWalkerTest extends DokuWikiTest
{
    private string $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = TMP_DIR . '/walker';
        $times = ['b10.txt' => 30, 'b9.txt' => 10, 'a/x.txt' => 20, 'c/d/y.txt' => 20, '_no.txt' => 1];
        foreach ($times as $file => $time) {
            io_makeFileDir("$this->dir/$file");
            touch("$this->dir/$file", $time);
        }
        touch("$this->dir/.hidden");
        mkdir("$this->dir/_dir");
    }

    protected function tearDown(): void
    {
        io_rmdir($this->dir, true);
        parent::tearDown();
    }

    /**
     * @return string[]
     */
    private function walk(mixed $sort = 'natural', string $dir = ''): array
    {
        $data = [];
        (new DirectoryWalker(
            $this->dir,
            static function (&$data, string $base, string $path, string $type, int $level, string $options): bool {
                $data[] = "$level$type$path$options";
                return $path !== '/c/d';
            },
            '!',
            $sort
        ))->walk($data, $dir);
        /** @var string[] $data */
        return $data;
    }

    public function testNaturalOrder(): void
    {
        $this->assertSame(
            ['1d/a!', '2f/a/x.txt!', '1d/c!', '2d/c/d!', '1f/b9.txt!', '1f/b10.txt!'],
            $this->walk()
        );
    }

    public function testNewestFilesFirst(): void
    {
        $this->assertSame(
            ['1d/a!', '2f/a/x.txt!', '1d/c!', '2d/c/d!', '1f/b10.txt!', '1f/b9.txt!'],
            $this->walk('date')
        );
    }

    public function testWithoutSorting(): void
    {
        $this->assertEqualsCanonicalizing($this->walk(), $this->walk(''));
    }

    public function testStartDirectory(): void
    {
        $this->assertSame(['1fc/d/y.txt!'], $this->walk('natural', 'c/d'));
    }

    public function testMissingDirectory(): void
    {
        $this->assertSame([], $this->walk('natural', 'missing'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideInvalidBases(): array
    {
        return ['empty' => [''], 'root' => ['/']];
    }

    #[DataProvider('provideInvalidBases')]
    public function testInvalidBase(string $base): void
    {
        $this->expectException(RuntimeException::class);
        $data = [];
        (new DirectoryWalker($base, static fn(): bool => false))->walk($data);
    }
}
