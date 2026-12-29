<?php

namespace dokuwiki\test\HTTP;

use dokuwiki\HTTP\RangeRequest;
use dokuwiki\test\mock\ResponseRecorder;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class RangeRequestTest extends DokuWikiTest
{
    private const CONTENT = '0123456789abcdefghij';

    private ResponseRecorder $response;

    public function setUp(): void
    {
        parent::setUp();
        $this->response = new ResponseRecorder();
    }

    private function send(?string $range, string $content = self::CONTENT): string
    {
        $fh = fopen('php://memory', 'w+');
        $this->assertIsResource($fh);
        fwrite($fh, $content);

        ob_start();
        (new RangeRequest($this->response, $range))->send($fh, strlen($content), 'text/plain');
        $output = (string)ob_get_clean();
        fclose($fh);
        return $output;
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function provideWholeFile(): array
    {
        return ['no header' => [null], 'no unit' => ['=1-2']];
    }

    #[DataProvider('provideWholeFile')]
    public function testWholeFile(?string $range): void
    {
        $this->assertSame(self::CONTENT, $this->send($range));
        $this->assertSame(200, $this->response->code);
        $this->assertSame(
            ['Accept-Ranges: bytes', 'Content-Type: text/plain', 'Content-Length: 20'],
            $this->response->headers
        );
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function provideRanges(): array
    {
        return [
            'start and end' => ['bytes=2-5', '2345', '2-5'],
            'open end' => ['bytes=15-', 'fghij', '15-19'],
            'without dash' => ['bytes=15', 'fghij', '15-19'],
            'last byte' => ['bytes=19-19', 'j', '19-19'],
            'without ranges' => ['bytes', self::CONTENT, '0-19'],
        ];
    }

    #[DataProvider('provideRanges')]
    public function testSingleRange(string $range, string $content, string $sent): void
    {
        $this->assertSame($content, $this->send($range));
        $this->assertSame(206, $this->response->code);
        $this->assertSame([
            'Accept-Ranges: bytes',
            'HTTP/1.1 206 Partial Content',
            'Content-Type: text/plain',
            'Content-Length: ' . strlen($content),
            "Content-Range: bytes $sent/20",
        ], $this->response->headers);
    }

    public function testMultipart(): void
    {
        $output = $this->send('bytes=0-1,18-');

        $this->assertSame(implode("\r\n", [
            '',
            '--D0KuW1K1B0uNDARY',
            'Content-Type: text/plain',
            'Content-Range: bytes 0-1/20',
            '',
            '01',
            '--D0KuW1K1B0uNDARY',
            'Content-Type: text/plain',
            'Content-Range: bytes 18-19/20',
            '',
            'ij',
            '--D0KuW1K1B0uNDARY--',
            '',
        ]), $output);
        $this->assertContains(
            'Content-Type: multipart/byteranges; boundary=D0KuW1K1B0uNDARY',
            $this->response->headers
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideBadRanges(): array
    {
        return [
            'start after end' => ['bytes=5-2'],
            'start after the file' => ['bytes=21-'],
            'end after the file' => ['bytes=0-21'],
            'second range' => ['bytes=0-1,50-60'],
        ];
    }

    #[DataProvider('provideBadRanges')]
    public function testBadRange(string $range): void
    {
        $this->assertSame('Bad Range Request!', $this->send($range));
        $this->assertSame(416, $this->response->code);
    }

    public function testLargeRange(): void
    {
        $content = random_bytes(50_000);

        $this->assertSame(substr($content, 1000, 40_000), $this->send('bytes=1000-40999', $content));
    }
}
