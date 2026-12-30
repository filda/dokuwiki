<?php

namespace dokuwiki\test\ChangeLog;

use dokuwiki\ChangeLog\RecentChanges;
use DokuWikiTest;

class RecentChangesTest extends DokuWikiTest
{
    private string $pageLog;
    private string $mediaLog;

    public function setUp(): void
    {
        global $conf;
        parent::setUp();
        $this->pageLog = $conf['metadir'] . '/recent-pages.changes';
        $this->mediaLog = $conf['metadir'] . '/recent-media.changes';
        io_saveFile(
            $this->pageLog,
            $this->line(10, '0:page') . $this->line(20, 'secret:page') . $this->line(30, 'page')
        );
        io_saveFile($this->mediaLog, $this->line(15, 'secret:image.png') . $this->line(25, 'image.png'));
    }

    private function line(int $date, string $id): string
    {
        return "$date\t127.0.0.1\tE\t$id\t\t\t\t\n";
    }

    private function recentChanges(): RecentChanges
    {
        return new RecentChanges(
            $this->pageLog,
            $this->mediaLog,
            static fn(string $id): int => str_starts_with($id, 'secret:') ? AUTH_NONE : AUTH_READ
        );
    }

    public function testChangesTheUserMayNotReadAreSkipped(): void
    {
        $changes = $this->recentChanges();

        $this->assertSame(
            ['page', 'image.png', '0:page'],
            array_column($changes->getLatest(0, 10, '', RECENTS_MEDIA_PAGES_MIXED), 'id')
        );
        $this->assertSame(['0:page', 'page'], array_column($changes->getSince(0), 'id'));
    }

    public function testNamespaceZero(): void
    {
        $changes = $this->recentChanges();

        $this->assertSame(['0:page'], array_column($changes->getLatest(0, 10, '0'), 'id'));
        $this->assertSame(['page'], array_column($changes->getLatest(0, 10, '', RECENTS_SKIP_SUBSPACES), 'id'));
    }

    public function testMissingChangelogsAreEmpty(): void
    {
        $changes = new RecentChanges('/missing', '/missing', static fn(): int => AUTH_READ);

        $this->assertSame([], $changes->getLatest(0, 10, '', RECENTS_MEDIA_PAGES_MIXED));
        $this->assertSame([], $changes->getSince(0));
    }
}
