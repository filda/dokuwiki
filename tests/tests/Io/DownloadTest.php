<?php

namespace dokuwiki\test\Io;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Io\Download;
use PHPUnit\Framework\Attributes\DataProvider;

class DownloadTest extends IoTestCase
{
    /**
     * @param array<string, string|string[]> $headers
     */
    private function download(string|false $response, array $headers = []): Download
    {
        $http = $this->createStub(DokuHTTPClient::class);
        $http->method('get')->willReturn($response);
        $http->resp_headers = $headers;

        return new class ($http) extends Download {
            public function __construct(private readonly DokuHTTPClient $http)
            {
                parent::__construct(1000, 0640);
            }

            protected function httpClient(): DokuHTTPClient
            {
                return $this->http;
            }
        };
    }

    public function testToFile(): void
    {
        $file = $this->dir . '/file';

        $this->assertTrue($this->download('content')->toFile('http://example.com', $file));
        $this->assertStringEqualsFile($file, 'content');
        $this->assertMode(0640, $file);
    }

    public function testFailedDownload(): void
    {
        $this->assertFalse($this->download(false)->toFile('http://example.com', $this->dir . '/file'));
        $this->assertFalse($this->download('')->toDirectory('http://example.com', $this->dir . '/', 'file'));
        $this->assertFileDoesNotExist($this->dir . '/file');
    }

    public function testNotWritable(): void
    {
        $this->assertFalse($this->download('content')->toFile('http://example.com', $this->dir . '/missing/file'));
    }

    /**
     * @return array<string, array{string|string[]|null, string}>
     */
    public static function provideHeaders(): array
    {
        return [
            'name' => ['attachment; filename="report.txt"', 'report.txt'],
            'path is dropped' => ['attachment; filename="../../report.txt"', 'report.txt'],
            'without name' => ['attachment', 'default.txt'],
            'sent twice' => [['attachment; filename="a"', 'attachment; filename="b"'], 'default.txt'],
            'missing' => [null, 'default.txt'],
        ];
    }

    /**
     * @param string|string[]|null $header
     */
    #[DataProvider('provideHeaders')]
    public function testToDirectory(string|array|null $header, string $name): void
    {
        $download = $this->download('content', $header === null ? [] : ['content-disposition' => $header]);

        $this->assertSame($name, $download->toDirectory('http://example.com', $this->dir . '/', 'default.txt'));
        $this->assertStringEqualsFile($this->dir . '/' . $name, 'content');
    }

    public function testToDirectoryWithoutAnyName(): void
    {
        $this->assertFalse($this->download('content')->toDirectory('http://example.com', $this->dir . '/'));
    }
}
