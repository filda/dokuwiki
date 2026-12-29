<?php

namespace dokuwiki\test\HTTP;

use dokuwiki\HTTP\ConditionalRequest;
use dokuwiki\test\mock\ResponseRecorder;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class ConditionalRequestTest extends DokuWikiTest
{
    private const TIME = 1_700_000_000;
    private const DATE = 'Tue, 14 Nov 2023 22:13:20 GMT';
    private const OTHER_DATE = 'Mon, 01 Jan 2001 00:00:00 GMT';

    private static function etag(): string
    {
        return '"' . hash('sha256', self::DATE) . '"';
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function provideHeaders(): array
    {
        return [
            'no headers' => ['', '', false],
            'current date' => [self::DATE, '', true],
            'other date' => [self::OTHER_DATE, '', false],
            'current etag' => ['', self::etag(), true],
            'other etag' => ['', '"other"', false],
            'both current' => [self::DATE, self::etag(), true],
            'only the date is current' => [self::DATE, '"other"', false],
            'only the etag is current' => [self::OTHER_DATE, self::etag(), false],
        ];
    }

    #[DataProvider('provideHeaders')]
    public function testAnswer(string $modifiedSince, string $noneMatch, bool $isCurrent): void
    {
        $response = new ResponseRecorder();
        $request = new ConditionalRequest($response, $modifiedSince, $noneMatch);

        $this->assertSame($isCurrent, $request->answer(self::TIME));

        $headers = ['Last-Modified: ' . self::DATE, 'ETag: ' . self::etag()];
        $this->assertSame($headers, array_slice($response->headers, 0, 2));
        $this->assertSame($isCurrent ? 304 : 200, $response->code);
        $this->assertSame($isCurrent, $response->isDiscarded);
    }
}
