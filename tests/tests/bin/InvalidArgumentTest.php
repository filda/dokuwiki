<?php

namespace dokuwiki\test\bin;

use dokuwiki\test\mock\CliScript;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The scripts explain a wrong argument instead of ending with a stack trace
 */
class InvalidArgumentTest extends DokuWikiTest
{
    /**
     * @return array<string, array{string, list<string>, string}>
     */
    public static function invalidArguments(): array
    {
        return [
            'unknown renderer' => ['render.php', ['--renderer', 'nope'], 'No such renderer nope'],
            'unknown namespace' => ['wantedpages.php', ['nope'], 'Unable to read directory'],
        ];
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArguments')]
    public function testInvalidArgument(string $script, array $arguments, string $message): void
    {
        $result = new CliScript(dirname(__DIR__, 3) . '/bin/' . $script, self::getTmpDir(), $arguments);

        $this->assertNotSame(0, $result->exitCode);
        $this->assertStringContainsString($message, $result->output);
        $this->assertStringNotContainsString('Stack trace', $result->output);
    }
}
