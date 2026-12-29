<?php

namespace dokuwiki\test\HTTP;

use dokuwiki\HTTP\CachedFile;
use dokuwiki\HTTP\ConditionalRequest;
use dokuwiki\HTTP\FileServer;
use dokuwiki\test\mock\ResponseRecorder;
use DokuWikiTest;

class CachedFileTest extends DokuWikiTest
{
    private const TIME = 1_700_000_000;

    private string $dir;

    private string $file;

    private ResponseRecorder $response;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = (string)io_mktmpdir();
        $this->file = $this->dir . '/cache.css';
        $this->response = new ResponseRecorder();
        file_put_contents($this->file, 'p {}');
        touch($this->file, self::TIME);
    }

    protected function tearDown(): void
    {
        io_rmdir($this->dir, true);
        parent::tearDown();
    }

    private function cached(
        bool $gzip = false,
        bool $debug = false,
        int $method = 0,
        string $modifiedSince = ''
    ): CachedFile {
        return new CachedFile(
            $this->response,
            new ConditionalRequest($this->response, $modifiedSince),
            new FileServer($this->response, $method, '/wiki/', '/', []),
            $gzip,
            $debug
        );
    }

    private function assertSends(string $content, CachedFile $cached, bool $isUsable = true): void
    {
        ob_start();
        $isComplete = $cached->send($this->file, $isUsable);
        $this->assertSame($content, ob_get_clean());
        $this->assertTrue($isComplete);
    }

    public function testUsableCacheIsSent(): void
    {
        $this->assertSends('p {}', $this->cached());

        $this->assertContains('Cache-Control: public, max-age=31536000', $this->response->headers);
        $this->assertContains('Last-Modified: Tue, 14 Nov 2023 22:13:20 GMT', $this->response->headers);
        $this->assertNotContains('X-CacheUsed: ' . $this->file, $this->response->headers);
    }

    public function testDebugHeader(): void
    {
        $this->assertSends('p {}', $this->cached(debug: true));

        $this->assertContains('X-CacheUsed: ' . $this->file, $this->response->headers);
    }

    public function testWebServerSendsTheCache(): void
    {
        $this->assertSends('', $this->cached(method: 2));

        $this->assertContains('X-Sendfile: ' . $this->file, $this->response->headers);
    }

    public function testBrowserHasTheCurrentVersion(): void
    {
        $this->assertSends('', $this->cached(modifiedSince: 'Tue, 14 Nov 2023 22:13:20 GMT'));

        $this->assertSame(304, $this->response->code);
    }

    public function testCompressedCache(): void
    {
        ob_start();
        $this->assertTrue($this->cached(gzip: true)->send($this->file, true));
        $this->assertSame('p {}', gzdecode((string)ob_get_clean()));
        $this->assertContains('Content-Encoding: gzip', $this->response->headers);
        $this->assertFileExists($this->file . '.gz');
    }

    public function testUnusableCache(): void
    {
        ob_start();
        $isComplete = $this->cached()->send($this->file, false);

        $this->assertSame('', ob_get_clean());
        $this->assertFalse($isComplete);
        $this->assertSame(200, $this->response->code);
    }

    public function testStore(): void
    {
        ob_start();
        $this->cached()->store($this->file, 'new');

        $this->assertSame('new', ob_get_clean());
        $this->assertStringEqualsFile($this->file, 'new');
        $this->assertSame('new', gzdecode((string)file_get_contents($this->file . '.gz')));
        $this->assertSame([], $this->response->headers);
    }

    public function testStoreAndSendCompressed(): void
    {
        ob_start();
        $this->cached(gzip: true)->store($this->file, 'new');

        $this->assertSame('new', gzdecode((string)ob_get_clean()));
        $this->assertSame(['Vary: Accept-Encoding', 'Content-Encoding: gzip'], $this->response->headers);
    }
}
