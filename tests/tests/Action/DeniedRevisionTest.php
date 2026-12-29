<?php

namespace dokuwiki\test\Action;

use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use TestRequest;

/**
 * doku.php must not tell anything about the revisions of a page the visitor may not read
 */
#[Group('integration')]
class DeniedRevisionTest extends DokuWikiTest
{
    private const CREATED = 1_700_000_000;

    public function setUp(): void
    {
        parent::setUp();
        global $AUTH_ACL;
        $AUTH_ACL = ["*\t@ALL\t1", "private:*\t@ALL\t0"];

        foreach (['private:page', 'public:page'] as $id) {
            saveWikiText($id, 'some text', 'created');
            // an old revision with a known time
            io_saveFile(wikiFN($id, self::CREATED), 'old text');
            $log = metaFN($id, '.changes');
            $old = implode("\t", [self::CREATED, '127.0.0.1', 'C', $id, '', 'created', '', '']) . "\n";
            io_saveFile($log, $old . io_readFile($log, false));
        }
    }

    /**
     * @return array<string, array{string, int|string}>
     */
    public static function parameterProvider(): array
    {
        return [
            'existing revision' => ['rev', self::CREATED],
            'missing revision' => ['rev', self::CREATED + 1],
            'date with a revision' => ['at', self::CREATED + 1],
            'date before the creation' => ['at', self::CREATED - 1],
            'invalid date' => ['at', 'nonsense'],
        ];
    }

    #[DataProvider('parameterProvider')]
    public function testDeniedPageIgnoresTheParameter(string $param, int|string $value): void
    {
        global $REV, $DATE_AT, $MSG;

        (new TestRequest())->get(['id' => 'private:page', $param => $value]);

        $this->assertSame(0, $REV);
        $this->assertEmpty($DATE_AT);
        $this->assertEmpty($MSG);
    }

    public function testReadablePageUsesTheParameter(): void
    {
        global $REV;

        $response = (new TestRequest())->get(['id' => 'public:page', 'rev' => self::CREATED]);
        $this->assertSame(self::CREATED, $REV);
        $this->assertStringContainsString('old text', $response->getContent());

        (new TestRequest())->get(['id' => 'public:page', 'at' => self::CREATED + 1]);
        $this->assertSame(self::CREATED, $REV);
    }
}
