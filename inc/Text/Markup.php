<?php

namespace dokuwiki\Text;

/**
 * Helpers for HTML, SVG and scripts
 */
class Markup
{
    /**
     * Build an string of html tag attributes
     *
     * Skips keys starting with '_', values get HTML encoded
     *
     * @param array $params array with (attribute name-attribute value) pairs
     * @param bool $skipEmptyStrings skip empty string values?
     * @return string
     * @author Andreas Gohr
     *
     */
    public static function buildAttributes($params, $skipEmptyStrings = false)
    {
        $url = '';
        $white = false;
        foreach ($params as $key => $val) {
            if ($key[0] == '_') continue;
            if ($val === '' && $skipEmptyStrings) continue;
            if ($white) $url .= ' ';

            $url .= $key . '="';
            $url .= Strings::escape($val);
            $url .= '"';
            $white = true;
        }
        return $url;
    }

    /**
     * Strips source mapping declarations from given text #601
     *
     * @param string &$text reference to the CSS or JavaScript code to clean
     */
    public static function stripSourceMaps(&$text)
    {
        $text = preg_replace('/^(\/\/|\/\*)[@#]\s+sourceMappingURL=.*?(\*\/)?$/im', '\\1\\2', $text);
    }

    /**
     * Returns the contents of a given SVG file for embedding
     *
     * Inlining SVGs saves on HTTP requests and more importantly allows for styling them through
     * CSS. However it should used with small SVGs only. The $maxsize setting ensures only small
     * files are embedded.
     *
     * This strips unneeded headers, comments and newline. The result is not a vaild standalone SVG!
     *
     * @param string $file full path to the SVG file
     * @param int $maxsize maximum allowed size for the SVG to be embedded
     * @return string|false the SVG content, false if the file couldn't be loaded
     */
    public static function inlineSvg($file, $maxsize = 2048)
    {
        $file = trim($file);
        if ($file === '') return false;
        if (!file_exists($file)) return false;
        if (filesize($file) > $maxsize) return false;
        if (!is_readable($file)) return false;
        $content = file_get_contents($file);
        $content = preg_replace('/<!--.*?(-->)/s', '', $content); // comments
        $content = preg_replace('/<\?xml .*?\?>/i', '', $content); // xml header
        $content = preg_replace('/<!DOCTYPE .*?>/i', '', $content); // doc type
        $content = preg_replace('/>\s+</s', '><', $content); // newlines between tags
        $content = trim($content);
        if (!str_starts_with($content, '<svg ')) return false;
        return $content;
    }
}
