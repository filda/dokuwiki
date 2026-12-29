<?php

namespace dokuwiki\test\Css;

use dokuwiki\Css\LessCompiler;
use dokuwiki\Css\LessException;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

/**
 * The bundled LESS compiler still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class LessCompilerTest extends DokuWikiTest
{
    public function testPlaceholdersBecomeVariables(): void
    {
        $compiler = new LessCompiler();
        $css = $compiler->applyStyle('a { color: __link__; b { color: @ini_link; } }', ['__link__' => '#00f']);

        $this->assertSame("a {\n  color: #00f;\n}\na b {\n  color: #00f;\n}\n", $compiler->parseLess($css));
    }

    public function testKeepsComments(): void
    {
        $css = '/* comment */ a { color: red; }';

        $this->assertStringNotContainsString('comment', (new LessCompiler())->parseLess($css));
        $this->assertStringContainsString('/* comment */', (new LessCompiler(true))->parseLess($css));
    }

    public function testErrorNamesTheFile(): void
    {
        $css = "/* XXXXXXXXX /first.css XXXXXXXXX */\na { color: red; }\n" .
            "/* XXXXXXXXX /second.css XXXXXXXXX */\nb { color: red; }\nc { color: @it's; }\n";

        $exception = null;
        try {
            (new LessCompiler())->parseLess($css);
        } catch (LessException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertStringContainsString(' in /second.css at line ', $exception->getMessage());
        $this->assertStringNotContainsString("'", $exception->getMessage());
        $this->assertStringContainsString("content: 'A fatal error", $exception->toCss());
        $this->assertStringContainsString('[' . $exception->getMessage() . "]';", $exception->toCss());
    }
}
