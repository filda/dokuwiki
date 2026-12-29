<?php

namespace dokuwiki\test\HTTP;

use dokuwiki\HTTP\FileServer;
use dokuwiki\test\mock\ResponseRecorder;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class FileServerTest extends DokuWikiTest
{
    private function server(ResponseRecorder $response, int $method): FileServer
    {
        return new FileServer($response, $method, '/wiki/lib/../', '/base/', [
            '/srv/media' => 'data/media/',
            '/srv/save/cache' => 'data/cache/',
            '/srv/save' => 'data/',
        ]);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function provideMethods(): array
    {
        return [
            'lighttpd' => [1, 'X-LIGHTTPD-send-file: /srv/media/a b.png'],
            'Apache' => [2, 'X-Sendfile: /srv/media/a b.png'],
            'nginx' => [3, 'X-Accel-Redirect: /base/data/media/a%20b.png'],
        ];
    }

    #[DataProvider('provideMethods')]
    public function testSend(int $method, string $header): void
    {
        $response = new ResponseRecorder();

        $this->assertTrue($this->server($response, $method)->send('/srv/media/a b.png'));
        $this->assertSame([$header], $response->headers);
        $this->assertTrue($response->isDiscarded);
    }

    public function testSendDisabled(): void
    {
        $response = new ResponseRecorder();

        $this->assertFalse($this->server($response, 0)->send('/srv/media/a.png'));
        $this->assertSame([], $response->headers);
        $this->assertFalse($response->isDiscarded);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideFiles(): array
    {
        return [
            'in the installation' => ['/wiki/lib/images/a.png', '/base/lib/images/a.png'],
            'in the most specific directory' => ['/srv/save/cache/x/a.png', '/base/data/cache/x/a.png'],
            'in the data directory' => ['/srv/save/tmp/a.png', '/base/data/tmp/a.png'],
            'similar name' => ['/srv/media2/a.png', '/base/_x_accel_redirect/srv/media2/a.png'],
            'path with dots' => ['/srv/save/../media/ž.png', '/base/data/media/%C5%BE.png'],
        ];
    }

    #[DataProvider('provideFiles')]
    public function testAccelUrl(string $file, string $url): void
    {
        $this->assertSame($url, $this->server(new ResponseRecorder(), 3)->accelUrl($file));
    }
}
