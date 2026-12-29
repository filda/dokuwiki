<?php

namespace dokuwiki\test\Media;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\Media\Fetch;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class FetchTest extends DokuWikiTest
{
    private const IMAGE = 'wiki:dokuwiki-128.png';

    public function setUp(): void
    {
        parent::setUp();
        global $AUTH_ACL;
        global $conf;
        $conf['useacl'] = 1;
        $conf['xsendfile'] = 0;
        $AUTH_ACL = ["*\t@ALL\t1", "private:*\t@ALL\t0"];
    }

    private function image(string $id): string
    {
        return (string)file_get_contents(mediaFN($id));
    }

    /**
     * @param array<string, string> $request
     */
    private function fetch(array $request): string
    {
        global $INPUT;
        $_GET = $request;
        $_REQUEST = $request;
        $INPUT = new Input();

        ob_start();
        Fetch::fromRequest()->out();
        return (string)ob_get_clean();
    }

    /**
     * @return array<mixed> the data of the event
     */
    private function eventData(string $event, callable $change): array
    {
        global $EVENT_HANDLER;
        $data = [];
        $EVENT_HANDLER->register_hook(
            $event,
            'BEFORE',
            null,
            static function (Event $event) use (&$data, $change): void {
                self::assertIsArray($event->data);
                $data = $event->data;
                $change($event);
            }
        );
        $this->fetch(['media' => self::IMAGE]);
        return $data;
    }

    public function testSendsTheFile(): void
    {
        $this->assertSame($this->image(self::IMAGE), $this->fetch(['media' => self::IMAGE]));
    }

    /**
     * @return array<string, array{array<string, string>, int, string}>
     */
    public static function errors(): array
    {
        return [
            'no media' => [['media' => ''], 400, 'Bad request'],
            'missing' => [['media' => 'wiki:nope.png'], 404, 'Not Found'],
            'forbidden' => [['media' => 'private:image.png'], 403, 'Forbidden'],
            'resize without token' => [['media' => self::IMAGE, 'w' => '20'], 412, 'Precondition Failed'],
            'external without token' => [['media' => 'http://example.com/a.png'], 412, 'Precondition Failed'],
            'missing revision' => [['media' => self::IMAGE, 'rev' => '12x34'], 404, 'Not Found'],
        ];
    }

    /**
     * @param array<string, string> $request
     */
    #[DataProvider('errors')]
    public function testErrors(array $request, int $status, string $message): void
    {
        $this->assertSame($message, $this->fetch($request));
        $this->assertSame($status, http_response_code());
    }

    public function testExternalFileThatIsNotAnImageIsRedirected(): void
    {
        $url = 'http://example.com/file.zip';
        $request = new \TestRequest();
        $response = $request->get(
            ['media' => $url, 'tok' => media_get_token($url, 0, 0)],
            '/lib/exe/fetch.php'
        );

        $this->assertSame('', $response->getContent());
        $this->assertSame([$url], $response->getData('send_redirect'));
    }

    /**
     * @return array<string, array{array<string, string>, int, int}>
     */
    public static function sizes(): array
    {
        return [
            'width' => [['w' => '64'], 64, 64],
            'crop' => [['w' => '64', 'h' => '32'], 64, 32],
            'fit' => [['w' => '64', 'h' => '32', 'fit' => '1'], 32, 32],
            'fit does not enlarge' => [['w' => '500', 'h' => '500', 'fit' => '1'], 128, 128],
        ];
    }

    /**
     * @param array<string, string> $size
     */
    #[DataProvider('sizes')]
    public function testResize(array $size, int $width, int $height): void
    {
        $token = media_get_token(self::IMAGE, (int)$size['w'], (int)($size['h'] ?? 0));
        $image = getimagesizefromstring($this->fetch(['media' => self::IMAGE, 'tok' => $token] + $size));

        $this->assertIsArray($image);
        $this->assertSame([$width, $height], [$image[0], $image[1]]);
    }

    public function testEventData(): void
    {
        $data = $this->eventData('FETCH_MEDIA_STATUS', static fn() => null);

        $this->assertSame(self::IMAGE, $data['media']);
        $this->assertSame(mediaFN(self::IMAGE), $data['file']);
        $this->assertSame(mediaFN(self::IMAGE), $data['orig']);
        $this->assertSame('image/png', $data['mime']);
        $this->assertSame('png', $data['ext']);
        $this->assertFalse($data['download']);
        $this->assertSame(-1, $data['cache']);
        $this->assertSame(200, $data['status']);
        $this->assertTrue($data['ispublic']);
    }

    public function testPluginChangesTheStatus(): void
    {
        $this->expectOutputString('');
        $data = $this->eventData('FETCH_MEDIA_STATUS', static function (Event $event): void {
            $event->data = array_merge((array)$event->data, ['status' => 403, 'statusmessage' => 'Not for you']);
        });

        $this->assertSame(200, $data['status']);
        $this->assertSame(403, http_response_code());
    }

    public function testPluginSendsTheFile(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('MEDIA_SENDFILE', 'BEFORE', null, static function (Event $event): void {
            echo 'from plugin';
            $event->preventDefault();
        });

        $this->assertSame('from plugin', $this->fetch(['media' => self::IMAGE]));
    }

    public function testGlobalsForPlugins(): void
    {
        global $MEDIA, $REV, $EXT, $MIME, $CACHE, $INPUT;
        $this->fetch(['media' => 'Wiki:nope', 'rev' => '12x34', 'cache' => 'nocache']);

        $this->assertSame('wiki:nope', $MEDIA);
        $this->assertSame('1234', $REV);
        $this->assertSame('1234', $INPUT->str('rev'));
        $this->assertSame('unknown', $EXT);
        $this->assertSame('application/octet-stream', $MIME);
        $this->assertSame(0, $CACHE);
    }

    public function testUnreadableFile(): void
    {
        ob_start();
        Fetch::sendFile('/does/not/exist', 'text/plain', true, 60, true);
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Could not read', $output);
        $this->assertSame(500, http_response_code());
    }

    public function testCalcCache(): void
    {
        global $conf;
        $conf['cachetime'] = 1234;

        $this->assertSame(0, Fetch::calcCache('NoCache'));
        $this->assertSame(1234, Fetch::calcCache('recache'));
        $this->assertSame(-1, Fetch::calcCache(''));
    }

    public function testRfc2231Encode(): void
    {
        $this->assertSame(' filename="a-b.png"', Fetch::rfc2231Encode('filename', 'a-b.png'));
        $this->assertSame(" filename*=utf-8'en'%C5%A1%20a.png", Fetch::rfc2231Encode('filename', 'š a.png'));
    }

    public function testFunctionsForPlugins(): void
    {
        global $INPUT;
        require_once DOKU_INC . 'inc/fetch.functions.php';
        $INPUT = new Input();
        $media = 'Wiki:DokuWiki-128.png';
        $file = '';

        $this->assertSame([200, null], checkFileStatus($media, $file));
        $this->assertSame(self::IMAGE, $media);
        $this->assertSame(mediaFN(self::IMAGE), $file);
        $this->assertSame(0, calc_cache('nocache'));
        $this->assertSame(' filename="a.png"', rfc2231_encode('filename', 'a.png'));

        ob_start();
        sendFile($file, 'image/png', false, 0);
        $this->assertSame($this->image(self::IMAGE), ob_get_clean());
    }
}
