<?php

namespace dokuwiki\test\Info;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Info\UpdateMessages;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class UpdateMessagesTest extends DokuWikiTest
{
    private string $cacheFile;

    private string $script;

    public function setUp(): void
    {
        parent::setUp();
        $this->cacheFile = self::getTmpDir() . '/messages.updmsg';
        $this->script = self::getTmpDir() . '/script.php';
        touch($this->script, time() - 1000);
    }

    protected function tearDown(): void
    {
        foreach ([$this->cacheFile, $this->script] as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
        parent::tearDown();
    }

    private function cache(string $content, int $age): void
    {
        file_put_contents($this->cacheFile, $content);
        touch($this->cacheFile, time() - $age);
        clearstatcache();
    }

    /**
     * @return string[]
     */
    private function messages(string|false $response): array
    {
        $http = $this->createStub(DokuHTTPClient::class);
        $http->method('get')->willReturnMap([['https://example.com/58', false, $response]]);

        $messages = new class ($this->cacheFile, $this->script, $http) extends UpdateMessages {
            public function __construct(
                string $cacheFile,
                string $script,
                private readonly DokuHTTPClient $http
            ) {
                parent::__construct('https://example.com/58', $cacheFile, $script);
            }

            protected function httpClient(): DokuHTTPClient
            {
                return $this->http;
            }
        };
        return $messages->get();
    }

    public function testDownloadWithoutCache(): void
    {
        $this->assertSame(['One', "Two\n%"], $this->messages("One\n%\nTwo\n%"));
        $this->assertStringEqualsFile($this->cacheFile, "One\n%\nTwo\n%");
    }

    public function testCurrentCacheIsUsed(): void
    {
        $this->cache("Cached\n%\n", 500);

        $this->assertSame(['Cached'], $this->messages("New\n%\n"));
    }

    public function testDownloadWhenCacheIsOlderThanADay(): void
    {
        touch($this->script, time() - 200_000);
        $this->cache("Cached\n%\n", 90_000);

        $this->assertSame(['New'], $this->messages("New\n%\n"));
    }

    public function testDownloadWhenScriptIsNewer(): void
    {
        $this->cache("Cached\n%\n", 2000);

        $this->assertSame([], $this->messages(''));
    }

    /**
     * @return array<string, array{string|false}>
     */
    public static function provideBadResponses(): array
    {
        return [
            'failed' => [false],
            'login page of a WiFi' => ['<html>Please log in</html>'],
        ];
    }

    #[DataProvider('provideBadResponses')]
    public function testBadResponseKeepsCacheForADay(string|false $response): void
    {
        $this->cache("Cached\n%\n", 2000);

        $this->assertSame(['Cached'], $this->messages($response));
        clearstatcache();
        $this->assertGreaterThan(time() - 100, filemtime($this->cacheFile));
    }
}
