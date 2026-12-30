<?php

namespace dokuwiki\test\Search;

use dokuwiki\Search\Exception\IndexLockException;
use dokuwiki\Search\Index\FileIndex;
use dokuwiki\Search\Index\Lock;
use dokuwiki\Search\Indexer;
use dokuwiki\Search\MetadataSearch;
use dokuwiki\test\Search\Collection\MockDirectCollection;
use dokuwiki\test\Search\Collection\MockLookupCollection;
use DokuWikiTest;

/**
 * The locks that collections and the indexer hold while they write
 */
class LockingTest extends DokuWikiTest
{
    public function setUp(): void
    {
        parent::setUp();
        // don't wait for the locks of other processes
        self::setInaccessibleProperty(new Lock(), 'waitTimeout', 0);
    }

    protected function tearDown(): void
    {
        global $conf;
        Lock::releaseAll();
        self::setInaccessibleProperty(new Lock(), 'waitTimeout', 3);
        foreach ($this->locks() as $name) {
            rmdir("$conf[lockdir]/$name.index");
        }
        parent::tearDown();
    }

    /**
     * @return list<string> names of the locked indexes
     *
     * @phpstan-impure
     */
    private function locks(): array
    {
        global $conf;
        // braces to find the lock of an index without a name, too
        $locks = glob($conf['lockdir'] . '/{,.}*.index', GLOB_BRACE) ?: [];
        return array_values(array_unique(array_map(static fn($lock) => basename($lock, '.index'), $locks)));
    }

    private function lockByOtherProcess(string $name): void
    {
        global $conf;
        mkdir("$conf[lockdir]/$name.index");
    }

    public function testCollectionLocksAllIndexes(): void
    {
        $collection = new MockLookupCollection('entity', 'token', 'freq', 'reverse');
        $collection->lock();
        $this->assertEqualsCanonicalizing(['entity', 'token', 'freq', 'reverse'], $this->locks());

        $collection->unlock();
        $this->assertSame([], $this->locks());

        $this->expectException(IndexLockException::class);
        $collection->addEntity('wiki:start', ['word']);
    }

    public function testCollectionLocksOnlyIndexesItHas(): void
    {
        $collection = new MockDirectCollection('entity', 'token');
        $collection->lock();

        $this->assertEqualsCanonicalizing(['entity', 'token'], $this->locks());
    }

    public function testDestroyedCollectionReleasesItsLocks(): void
    {
        $collection = new MockLookupCollection();
        $collection->lock();
        unset($collection);

        $this->assertSame([], $this->locks());
    }

    public function testFailedLockReleasesTheOthers(): void
    {
        $this->lockByOtherProcess('reverse');
        $collection = new MockLookupCollection('entity', 'token', 'freq', 'reverse');

        try {
            $collection->lock();
            $this->fail('the lock of the other process was ignored');
        } catch (IndexLockException) {
            $this->assertSame(['reverse'], $this->locks());
        }
    }

    public function testCollectionKeepsTheLockOfSharedIndex(): void
    {
        $pageIndex = new FileIndex('page', '', true);
        $collection = new MockLookupCollection($pageIndex, 'token', 'freq', 'reverse');
        $collection->lock();
        $this->assertEqualsCanonicalizing(['page', 'token', 'freq', 'reverse'], $this->locks());

        $collection->unlock();
        $this->assertSame(['page'], $this->locks());
        $this->assertTrue($pageIndex->isWritable());
    }

    public function testIndexerReleasesItsLocks(): void
    {
        $indexer = new Indexer();
        saveWikiText('locking:page', 'some words', 'created');

        $indexer->addPage('locking:page');
        $this->assertSame([], $this->locks());
        $indexer->updateMetadataRegistry(['locking']);
        $this->assertSame([], $this->locks());
        $this->assertTrue($indexer->renamePage('locking:page', 'locking:renamed'));
        $this->assertSame([], $this->locks());
        $this->assertFalse($indexer->renamePage('locking:missing', 'locking:other'));
        $this->assertSame([], $this->locks());
        $indexer->deletePage('locking:renamed');
        $this->assertSame([], $this->locks());
        $indexer->clear();
        $this->assertSame([], $this->locks());
    }

    public function testClearRespectsTheLockOfOtherProcess(): void
    {
        $indexer = new Indexer();
        saveWikiText('locking:clear', 'some words', 'created');
        $indexer->addPage('locking:clear');
        $this->lockByOtherProcess('page');

        try {
            $indexer->clear();
            $this->fail('the lock of the other process was ignored');
        } catch (IndexLockException) {
            $this->assertContains('locking:clear', (new MetadataSearch())->getPages());
        }
    }

    public function testMetadataRegistryIsLocked(): void
    {
        $this->lockByOtherProcess('metadata');

        $this->expectException(IndexLockException::class);
        (new Indexer())->updateMetadataRegistry(['locking']);
    }
}
