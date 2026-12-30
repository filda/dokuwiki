<?php

namespace dokuwiki\test\Rendering;

use dokuwiki\Rendering\CodeHighlighter;
use DokuWikiTest;

class CodeHighlighterTest extends DokuWikiTest
{
    public function testHighlight(): void
    {
        $highlighter = new CodeHighlighter('_blank');
        $html = $highlighter->highlight("  \n\nstrlen('a');\n  \n", 'PHP');

        $this->assertStringStartsWith("<pre class=\"code php\"><a target=", $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString("<span class=\"st_h\">'a'</span>", $html);
        $this->assertStringEndsWith('</span></pre>', $html);
    }

    public function testWrapper(): void
    {
        $highlighter = new CodeHighlighter('');

        $this->assertSame('<code class="code text">a &lt; b</code>', $highlighter->highlight('a < b', 'text', 'code'));
        $this->assertSame('a &lt; b', $highlighter->highlight('a < b', 'text', ''));
    }

    public function testOptions(): void
    {
        $options = ['enable_line_numbers' => 1, 'start_line_numbers_at' => 7, 'unknown' => 1];

        $this->assertStringContainsString(
            '<ol start="7">',
            (new CodeHighlighter(''))->highlight('a', 'text', 'pre', $options)
        );
    }

    /**
     * Highlights the same code after its cache file was changed
     *
     * @param list<string> $dependencies
     */
    private function highlightAgain(string $code, array $dependencies, bool $purge = false): string
    {
        global $conf;
        (new CodeHighlighter(''))->highlight($code, 'text');
        foreach (glob($conf['cachedir'] . '/?/*.code') ?: [] as $file) {
            io_saveFile($file, 'cached');
            touch($file, 2000000000);
        }
        clearstatcache();
        return (new CodeHighlighter('', $dependencies, $purge))->highlight($code, 'text', '');
    }

    public function testCache(): void
    {
        $dependency = wikiFN('highlighter:dependency');
        io_saveFile($dependency, 'x');

        $this->assertSame('cached', $this->highlightAgain('one', []));
        $this->assertSame('cached', $this->highlightAgain('two', [$dependency]));
        $this->assertSame('three', $this->highlightAgain('three', [], true));
        touch($dependency, 2000000000);
        $this->assertSame('four', $this->highlightAgain('four', [$dependency]));
    }
}
