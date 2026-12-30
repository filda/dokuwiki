<?php

namespace dokuwiki\Rendering;

use GeSHi;

/**
 * Highlights source code with GeSHi
 *
 * @author Christopher Smith <chris@jalakai.co.uk>
 * @author Andreas Gohr <andi@splitbrain.org>
 */
class CodeHighlighter
{
    /**
     * @param string       $linkTarget   Target of the links to the documentation of functions
     * @param list<string> $dependencies Files that make the cache invalid when they change
     * @param bool         $purge        Ignore the cache
     */
    public function __construct(
        private readonly string $linkTarget,
        private readonly array $dependencies = [],
        private readonly bool $purge = false
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf, $config_cascade, $INPUT;

        return new self(
            $conf['target']['extern'],
            [DOKU_INC . 'vendor/composer/installed.json', reset($config_cascade['main']['default'])],
            $INPUT->bool('purge')
        );
    }

    /**
     * @param string                    $code     Source code
     * @param string                    $language Language of the code
     * @param string                    $wrapper  HTML element around the code, empty for none
     * @param array<string, mixed>|null $options  GeSHi methods to call and their argument
     * @return string XHTML
     */
    public function highlight(string $code, string $language, string $wrapper = 'pre', ?array $options = null): string
    {
        $language = strtolower($language);
        $code = $this->removeBlankLines($code);

        $optionsHash = md5(serialize($options)); // NOSONAR it only names the cache file
        $cache = getCacheName($language . $code . $optionsHash, '.code');
        if ($this->isUsable($cache)) {
            $highlighted = (string)io_readFile($cache, false);
        } else {
            $highlighted = $this->runGeshi($code, $language, $options ?? []);
            io_saveFile($cache, $highlighted);
        }

        return $wrapper ? "<$wrapper class=\"code $language\">$highlighted</$wrapper>" : $highlighted;
    }

    /**
     * Remove a blank line at the beginning and at the end
     */
    private function removeBlankLines(string $code): string
    {
        return (string)preg_replace('/(?:^\s*?\n)|(?:\s*?\n$)/', '', $code);
    }

    private function isUsable(string $cache): bool
    {
        if ($this->purge || !file_exists($cache)) {
            return false;
        }
        $time = filemtime($cache);
        foreach ($this->dependencies as $file) {
            if ($time <= filemtime($file)) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function runGeshi(string $code, string $language, array $options): string
    {
        $geshi = new GeSHi($code, $language);
        $geshi->set_encoding('utf-8');
        $geshi->enable_classes();
        $geshi->set_header_type(GESHI_HEADER_PRE);
        $geshi->set_link_target($this->linkTarget);
        foreach ($options as $method => $argument) {
            if (is_callable([$geshi, $method])) {
                $geshi->$method($argument);
            }
        }

        // the wrapper of GeSHi is needed to avoid <BR> in the text, our own one replaces it
        return trim((string)preg_replace('!(?:^<pre[^>]*>)|(?:</pre>$)!', '', $geshi->parse_code()), "\n\r");
    }
}
