<?php

namespace dokuwiki\test\inc;

use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Recent changes and entries for media files as the functions of inc/changelog.php return and write them
 */
class ChangelogFunctionsTest extends DokuWikiTest
{
    private const PAGES = [
        [10, 'C', 'old'],
        [20, 'C', 'ns:page'],
        [30, 'E', 'ns:sub:page'],
        [40, 'e', 'minor'],
        [50, 'E', 'secret:page'],
        [55, 'E', 'hidden'],
        [60, 'E', 'old'],
        [70, 'D', 'ns:deleted'],
    ];

    private const MEDIA = [
        [15, 'C', 'ns:image.png'],
        [25, 'C', 'image.png'],
        [60, 'E', 'image.png'],
        [65, 'D', 'secret:image.png'],
        [66, 'D', 'gone.png'],
    ];

    public function setUp(): void
    {
        global $conf, $AUTH_ACL;
        parent::setUp();
        $conf['changelog'] = $conf['metadir'] . '/functions-pages.changes';
        $conf['media_changelog'] = $conf['metadir'] . '/functions-media.changes';
        $conf['hidepages'] = '^:hidden$';
        $conf['useacl'] = 1;
        $AUTH_ACL = ["*\t@ALL\t1", "secret:*\t@ALL\t0"];
        $this->write($conf['changelog'], self::PAGES);
        $this->write($conf['media_changelog'], self::MEDIA);
        foreach (['old', 'ns:page', 'ns:sub:page', 'minor'] as $id) {
            io_saveFile(wikiFN($id), 'x');
        }
        foreach (['image.png', 'ns:image.png'] as $id) {
            io_saveFile(mediaFN($id), 'x');
        }
    }

    /**
     * @param list<array{int, string, string}> $changes
     */
    private function write(string $file, array $changes): void
    {
        $lines = array_map(static fn(array $change) => vsprintf("%d\t127.0.0.1\t%s\t%s\t\t\t\t\n", $change), $changes);
        // broken lines are ignored
        io_saveFile($file, "\nbroken\n" . implode('', $lines));
    }

    /**
     * @param array<mixed> $changes
     * @return list<string>
     */
    private function format(array $changes): array
    {
        return array_map(
            static fn(int $date, string $id): string => $date . ' ' . $id,
            array_column($changes, 'date'),
            array_column($changes, 'id')
        );
    }

    private function lastLine(string $file): string
    {
        return implode('', array_slice(file($file) ?: [], -1));
    }

    /**
     * @return array<string, array{string, int, list<string>}>
     */
    public static function provideFilters(): array
    {
        return [
            'only the newest change of each page' => [
                '', 0, ['70 ns:deleted', '60 old', '40 minor', '30 ns:sub:page', '20 ns:page'],
            ],
            'without deleted pages' => [
                '', RECENTS_SKIP_DELETED, ['60 old', '40 minor', '30 ns:sub:page', '20 ns:page'],
            ],
            'without minor changes' => [
                '', RECENTS_SKIP_MINORS, ['70 ns:deleted', '60 old', '30 ns:sub:page', '20 ns:page'],
            ],
            'only new pages' => ['', RECENTS_ONLY_CREATION, ['20 ns:page', '10 old']],
            'only pages of the root namespace' => ['', RECENTS_SKIP_SUBSPACES, ['60 old', '40 minor']],
            'namespace' => ['ns', 0, ['70 ns:deleted', '30 ns:sub:page', '20 ns:page']],
            'namespace without those below' => ['ns', RECENTS_SKIP_SUBSPACES, ['70 ns:deleted', '20 ns:page']],
            'part of a namespace name' => ['n', 0, []],
            'several filters' => ['ns', RECENTS_SKIP_SUBSPACES | RECENTS_SKIP_DELETED, ['20 ns:page']],
            'media files' => ['', RECENTS_MEDIA_CHANGES, ['66 gone.png', '60 image.png', '15 ns:image.png']],
            'media files without the deleted ones' => [
                '', RECENTS_MEDIA_CHANGES | RECENTS_SKIP_DELETED, ['60 image.png', '15 ns:image.png'],
            ],
            'pages and media files, media files first' => [
                '',
                RECENTS_MEDIA_PAGES_MIXED,
                [
                    '70 ns:deleted', '66 gone.png', '60 image.png', '60 old', '40 minor',
                    '30 ns:sub:page', '20 ns:page', '15 ns:image.png',
                ],
            ],
            'pages and media files of a namespace without the deleted ones' => [
                'ns',
                RECENTS_MEDIA_PAGES_MIXED | RECENTS_SKIP_DELETED,
                ['30 ns:sub:page', '20 ns:page', '15 ns:image.png'],
            ],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideFilters')]
    public function testRecentChanges(string $namespace, int $flags, array $expected): void
    {
        $this->assertSame($expected, $this->format(getRecents(0, 100, $namespace, $flags)));
    }

    /**
     * @return array<string, array{int, int, int, list<string>}>
     */
    public static function providePages(): array
    {
        return [
            'first' => [0, 2, 0, ['70 ns:deleted', '60 old']],
            'second' => [2, 2, 0, ['40 minor', '30 ns:sub:page']],
            'last' => [4, 2, 0, ['20 ns:page']],
            'beyond the end' => [5, 2, 0, []],
            'nothing requested' => [0, 0, 0, []],
            'pages and media files' => [1, 3, RECENTS_MEDIA_PAGES_MIXED, ['66 gone.png', '60 image.png', '60 old']],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('providePages')]
    public function testRecentChangesByPages(int $first, int $num, int $flags, array $expected): void
    {
        $this->assertSame($expected, $this->format(getRecents($first, $num, '', $flags)));
    }

    public function testFieldsOfAChange(): void
    {
        $expected = [
            'date' => 60, 'ip' => '127.0.0.1', 'type' => 'E', 'id' => 'old', 'user' => '', 'sum' => '',
            'extra' => '', 'sizechange' => null, 'perms' => AUTH_READ, 'mode' => 'page',
        ];

        $this->assertEquals([$expected], getRecents(1, 1));
        unset($expected['mode']);
        $this->assertEquals([$expected], getRecentsSince(60, 60));
        $this->assertSame('media', getRecents(0, 1, '', RECENTS_MEDIA_CHANGES)[0]['mode']);
        $this->assertSame(
            ['page', 'media', 'media', 'page'],
            array_column(getRecents(0, 4, '', RECENTS_MEDIA_PAGES_MIXED), 'mode')
        );
    }

    /**
     * @return array<string, array{int, int|null, string, int, list<string>}>
     */
    public static function providePeriods(): array
    {
        return [
            'open end' => [40, null, '', 0, ['40 minor', '60 old', '70 ns:deleted']],
            'with an end' => [30, 60, '', 0, ['30 ns:sub:page', '40 minor', '60 old']],
            'end before the start' => [60, 30, '', 0, []],
            'namespace' => [0, null, 'ns', 0, ['20 ns:page', '30 ns:sub:page', '70 ns:deleted']],
            'media files' => [
                15, null, '', RECENTS_MEDIA_CHANGES, ['15 ns:image.png', '60 image.png', '66 gone.png'],
            ],
            'newer change of the same page after the end' => [0, 20, '', 0, ['20 ns:page']],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('providePeriods')]
    public function testChangesOfAPeriod(int $from, ?int $to, string $namespace, int $flags, array $expected): void
    {
        $this->assertSame($expected, $this->format(getRecentsSince($from, $to, $namespace, $flags)));
    }

    public function testMissingChangelogs(): void
    {
        global $conf;
        $conf['changelog'] = $conf['media_changelog'] = $conf['metadir'] . '/functions-none.changes';

        $this->assertSame([], getRecents(0, 10));
        $this->assertSame([], getRecents(0, 10, '', RECENTS_MEDIA_PAGES_MIXED));
        $this->assertSame([], getRecentsSince(0));
        $this->assertSame([], getRecentsSince(0, null, '', RECENTS_MEDIA_CHANGES));
    }

    public function testLineIsUsedOncePerPage(): void
    {
        $line = "10\t127.0.0.1\tE\tpage\t\t\t\t\n";
        $seen = [];

        $change = _handleRecentLogLine($line, '', 0, $seen);
        $this->assertIsArray($change);
        $this->assertSame('page', $change['id']);
        $this->assertSame(['page' => 1], $seen);
        $this->assertFalse(_handleRecentLogLine($line, '', 0, $seen));
    }

    public function testSkippedLines(): void
    {
        $seen = [];

        $this->assertFalse(_handleRecentLogLine('', '', 0, $seen));
        $this->assertFalse(_handleRecentLogLine("10\t127.0.0.1\te\tpage\t\t\t\t\n", '', RECENTS_SKIP_MINORS, $seen));
        // an older change of the page can still be used
        $this->assertSame([], $seen);
        $this->assertFalse(_handleRecentLogLine("10\t127.0.0.1\tE\tsecret:page\t\t\t\t\n", '', 0, $seen));
        $this->assertSame(['secret:page' => 1], $seen);
    }

    /**
     * @return array<string, array{array<string, bool>|null, string}>
     */
    public static function provideFlags(): array
    {
        return [
            'change in the wiki' => [null, "7\t87.142.120.6\tR\tentry:file.png\tjane\treverted\t5\t-3\n"],
            'external edit' => [
                ['ExternalEdit' => true],
                "7\t127.0.0.1\tR\tentry:file.png\t\treverted\t5\t-3\n",
            ],
        ];
    }

    /**
     * @param array<string, bool>|null $flags
     */
    #[DataProvider('provideFlags')]
    public function testMediaEntry(?array $flags, string $expected): void
    {
        global $conf, $INPUT;
        $INPUT->server->set('REMOTE_USER', 'jane');
        $INPUT->server->set('REMOTE_ADDR', '87.142.120.6');

        addMediaLogEntry(7, 'Entry:File.png', DOKU_CHANGE_TYPE_REVERT, 'reverted', 5, $flags, -3);

        $this->assertSame($expected, $this->lastLine(mediaMetaFN('entry:file.png', '.changes')));
        $this->assertSame($expected, $this->lastLine($conf['media_changelog']));
    }

    public function testMediaEntryDefaults(): void
    {
        $before = time();
        addMediaLogEntry(0, 'entry:default.png');

        $line = $this->lastLine(mediaMetaFN('entry:default.png', '.changes'));
        $this->assertGreaterThanOrEqual($before, (int)$line);
        $this->assertStringEndsWith("\tE\tentry:default.png\t\t\t\t\n", $line);
    }
}
