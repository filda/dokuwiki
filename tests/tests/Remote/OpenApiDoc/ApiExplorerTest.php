<?php

namespace dokuwiki\test\Remote\OpenApiDoc;

use dokuwiki\Input\Input;
use dokuwiki\Remote\OpenApiDoc\ApiExplorer;
use DokuWikiTest;

class ApiExplorerTest extends DokuWikiTest
{
    /**
     * @param array<string, string> $request
     */
    private function getOutput(array $request = []): string
    {
        $_GET = $request;
        $_REQUEST = $request;

        ob_start();
        (new ApiExplorer(new Input()))->out();
        return (string)ob_get_clean();
    }

    public function testSpecification(): void
    {
        $spec = json_decode($this->getOutput(['spec' => '1']), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($spec);
        $this->assertArrayHasKey('openapi', $spec);
        $this->assertArrayHasKey('paths', $spec);
    }

    public function testPage(): void
    {
        $html = $this->getOutput();

        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertStringContainsString('spec-url="' . constant('DOKU_URL') . 'lib/exe/openapi.php?spec=1"', $html);
        $this->assertStringContainsString('You are currently not logged in.', $html);
    }

    public function testPageForUser(): void
    {
        $_SERVER['REMOTE_USER'] = 'jane<';

        $this->assertStringContainsString('logged in as <strong>jane&lt;</strong>', $this->getOutput());
    }

    public function testDuplicateErrorCodesAreShownForDebugging(): void
    {
        $codes = static fn(string $html): array => preg_match_all('#<tr><td>(\d+)</td>#', $html, $m) ? $m[1] : [];
        $shown = $codes($this->getOutput());

        $this->assertSame(array_values(array_unique($shown)), $shown);
        $this->assertGreaterThan(count($shown), count($codes($this->getOutput(['debug' => '1']))));
    }
}
