<?php

namespace dokuwiki\test\HTTP;

use dokuwiki\HTTP\Response;
use dokuwiki\test\mock\ResponseRecorder;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class ResponseTest extends DokuWikiTest
{
    protected function tearDown(): void
    {
        http_response_code(200);
        parent::tearDown();
    }

    /**
     * @return array<string, array{int, string, string}>
     */
    public static function provideStatus(): array
    {
        return [
            'known code' => [404, '', 'HTTP/1.1 404 Not Found'],
            'own text' => [404, 'Gone fishing', 'HTTP/1.1 404 Gone fishing'],
            'unknown code' => [599, '', 'HTTP/1.1 599 '],
        ];
    }

    #[DataProvider('provideStatus')]
    public function testStatus(int $code, string $text, string $header): void
    {
        $response = new ResponseRecorder();

        $response->status($code, $text);

        $this->assertSame([$header], $response->headers);
        $this->assertSame($code, $response->code);
    }

    public function testStatusForCgi(): void
    {
        $response = new ResponseRecorder('Status:');

        $response->status(503);

        $this->assertSame(['Status: 503 Service Unavailable'], $response->headers);
    }

    public function testHeaderKeepsTheStatus(): void
    {
        $response = Response::fromRequest();

        $response->status(404);
        $response->header('X-Test: yes');

        $this->assertSame(404, http_response_code());
    }

    public function testDiscardOutput(): void
    {
        $level = ob_get_level();
        ob_start();
        echo 'dropped';

        (new Response())->discardOutput();

        $this->assertSame($level, ob_get_level());
    }
}
