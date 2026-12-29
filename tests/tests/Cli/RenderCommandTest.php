<?php

namespace dokuwiki\test\Cli;

use dokuwiki\Cli\RenderCommand;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use splitbrain\phpcli\Exception;

/**
 * The bundled php-cli still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class RenderCommandTest extends CommandTestCase
{
    /**
     * @param list<string> $arguments
     */
    private function render(string $syntax, array $arguments = []): string
    {
        $input = fopen('php://memory', 'w+');
        $this->assertIsResource($input);
        fwrite($input, $syntax);
        rewind($input);

        return $this->runCommand(static fn() => new RenderCommand($input, false), $arguments);
    }

    public function testRendersXhtmlByDefault(): void
    {
        $this->assertSame("\n<p>\n<strong>bold</strong>\n</p>\n", $this->render('**bold**'));
    }

    public function testRendererOption(): void
    {
        $text = "====== Title ======\n\nfirst\n\nsecond\n\nthird";

        $this->assertStringContainsString('third', $this->render($text));
        $this->assertStringNotContainsString('third', $this->render($text, ['--renderer', 'xhtmlsummary']));
    }

    public function testUnknownRenderer(): void
    {
        $this->expectException(Exception::class);
        $this->render('text', ['--renderer', 'nope']);
    }
}
