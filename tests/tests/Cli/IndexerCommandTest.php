<?php

namespace dokuwiki\test\Cli;

use dokuwiki\Cli\IndexerCommand;
use dokuwiki\Logger;
use dokuwiki\Search\Indexer;
use dokuwiki\test\mock\CliLogRecorder;
use RuntimeException;

class IndexerCommandTest extends CommandTestCase
{
    /** @var list<array{string, bool}> page and force */
    private array $indexed = [];

    /** the page the indexer fails for */
    private string $failing = '';

    private int $cleared = 0;

    private string $pageDir;

    public function setUp(): void
    {
        parent::setUp();
        $this->pageDir = self::getTmpDir() . '/indexercommand';
        mkdir($this->pageDir . '/ns', 0700, true);
        file_put_contents($this->pageDir . '/start.txt', 'start');
        file_put_contents($this->pageDir . '/ns/page.txt', 'page');
    }

    protected function tearDown(): void
    {
        \TestUtils::rdelete($this->pageDir);
        parent::tearDown();
    }

    /**
     * @param list<string> $arguments
     * @return list<array{string, string}> the log
     */
    private function runIndexer(array $arguments = []): array
    {
        $indexer = $this->createStub(Indexer::class);
        $indexer->method('addPage')->willReturnCallback(function (string $page, bool $force): bool {
            if ($page === $this->failing) {
                throw new RuntimeException('broken');
            }
            $this->indexed[] = [$page, $force];
            return true;
        });
        $indexer->method('clear')->willReturnCallback(function (): void {
            $this->assertSame([], $this->indexed);
            $this->cleared++;
        });

        $command = null;
        $this->runCommand(function () use ($indexer, &$command) {
            return $command = new class ($indexer, $this->pageDir, false) extends IndexerCommand {
                use CliLogRecorder;
            };
        }, $arguments);
        $this->assertNotNull($command);
        return $command->log;
    }

    public function testIndexesAllPages(): void
    {
        $log = $this->runIndexer();

        $this->assertSame([['ns:page', false], ['start', false]], $this->indexed);
        $this->assertSame(0, $this->cleared);
        $this->assertSame([
            ['notice', 'Searching pages...'],
            ['info', '2 pages found.'],
            ['notice', 'ns:page indexing...'],
            ['success', 'ns:page indexed.'],
            ['notice', 'start indexing...'],
            ['success', 'start indexed.'],
        ], $log);
    }

    public function testClearForcesIndexing(): void
    {
        $log = $this->runIndexer(['--clear']);

        $this->assertSame(1, $this->cleared);
        $this->assertSame([['ns:page', true], ['start', true]], $this->indexed);
        $this->assertSame([['notice', 'Clearing index...'], ['success', 'Index cleared.']], array_slice($log, 0, 2));
    }

    public function testContinuesAfterAnError(): void
    {
        $this->failing = 'ns:page';
        $log = $this->runIndexer(['--loglevel', 'error']);

        $this->assertSame([['start', false]], $this->indexed);
        $this->assertSame([['error', 'ns:page indexing error: broken']], $log);
    }

    public function testQuietIsDeprecated(): void
    {
        $this->failing = 'ns:page';
        Logger::getInstance(Logger::LOG_DEPRECATED)->expect('--quiet');

        $this->assertSame([], $this->runIndexer(['--quiet']));
        $this->assertSame([['start', false]], $this->indexed);
    }
}
