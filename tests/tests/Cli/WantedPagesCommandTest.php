<?php

namespace dokuwiki\test\Cli;

use dokuwiki\Cli\WantedPagesCommand;
use dokuwiki\test\mock\CliLogRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use splitbrain\phpcli\Exception;

/**
 * The bundled php-cli still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class WantedPagesCommandTest extends CommandTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        $conf['camelcase'] = 1;

        $links = '[[b]] [[b#section]] [[missing]] [[missing#section]]';
        saveWikiText('wantedtest:a', $links . ' [[:2025]] WantedPage', 'test');
        saveWikiText('wantedtest:b', '[[missing]] [[a]] [[https://example.com]]', 'test');
        saveWikiText('wantedtest:sub:c', '[[deep]]', 'test');
        mkdir(dirname(wikiFN('wantedtest:a')) . '/_ignored', 0700, true);
        file_put_contents(dirname(wikiFN('wantedtest:a')) . '/_ignored/d.txt', '[[ignored]]');
        file_put_contents(dirname(wikiFN('wantedtest:a')) . '/notes.md', '[[ignored]]');
    }

    protected function tearDown(): void
    {
        self::setupDataDir();
        parent::tearDown();
    }

    /**
     * @param list<string> $arguments
     */
    private function runWantedPages(array $arguments, bool $camelCase = false): string
    {
        global $conf;
        $pageDir = $conf['datadir'];

        return $this->runCommand(
            static fn() => new class ($pageDir, $camelCase, false) extends WantedPagesCommand {
                use CliLogRecorder;
            },
            $arguments
        );
    }

    /**
     * @return array<string, array{list<string>, bool, list<string>}>
     */
    public static function listings(): array
    {
        return [
            'by wanted page' => [['wantedtest'], false, [
                '2025 wantedtest:a',
                'wantedtest:missing wantedtest:a',
                'wantedtest:missing wantedtest:b',
                'wantedtest:sub:deep wantedtest:sub:c',
            ]],
            'by origin' => [['--sort', 'origin', 'wantedtest'], false, [
                'wantedtest:a 2025',
                'wantedtest:a wantedtest:missing',
                'wantedtest:b wantedtest:missing',
                'wantedtest:sub:c wantedtest:sub:deep',
            ]],
            'only wanted pages' => [['--skip', 'wantedtest'], false, [
                '2025',
                'wantedtest:missing',
                'wantedtest:sub:deep',
            ]],
            'one namespace' => [['wantedtest:sub'], false, ['wantedtest:sub:deep wantedtest:sub:c']],
            'camel case links' => [['--skip', 'wantedtest'], true, [
                '2025',
                'wantedtest:missing',
                'wantedtest:sub:deep',
                'wantedtest:wantedpage',
            ]],
        ];
    }

    /**
     * @param list<string> $arguments
     * @param list<string> $expected
     */
    #[DataProvider('listings')]
    public function testListing(array $arguments, bool $camelCase, array $expected): void
    {
        $output = $this->runWantedPages($arguments, $camelCase);

        $this->assertSame($expected, explode("\n", trim((string)preg_replace('/ +/', ' ', $output))));
    }

    public function testWholeWiki(): void
    {
        $pages = explode("\n", trim($this->runWantedPages(['--skip'])));

        $this->assertContains('wantedtest:missing', $pages);
        $this->assertContains('wiki:nonexisting', $pages);
    }

    public function testUnknownNamespace(): void
    {
        $this->expectException(Exception::class);
        $this->runWantedPages(['nosuchnamespace']);
    }
}
