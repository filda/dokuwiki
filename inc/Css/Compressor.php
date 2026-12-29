<?php

namespace dokuwiki\Css;

/**
 * Removes comments and whitespace from CSS
 */
class Compressor
{
    /**
     * Very simple CSS optimizer
     *
     * @param string $css
     * @return string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public function compress(string $css): string
    {
        // replace quoted strings with placeholder
        $quote_storage = [];

        $quote_cb = function ($match) use (&$quote_storage) {
            $quote_storage[] = $match[0];
            return '"STR' . (count($quote_storage) - 1) . '"';
        };

        $css = preg_replace_callback('/(([\'"]).*?(?<!\\\\)\2)/', $quote_cb, $css);

        // strip comments through a callback
        $css = preg_replace_callback('#(/\*)(.*?)(\*/)#s', $this->commentCallback(...), $css);

        // strip (incorrect but common) one line comments
        $css = preg_replace_callback('/^.*\/\/.*$/m', $this->oneLineCommentCallback(...), $css);

        // strip whitespaces
        $css = preg_replace('![\r\n\t ]+!', ' ', $css);
        $css = preg_replace('/ ?([;,{}\/]) ?/', '\\1', $css);
        $css = preg_replace('/ ?: /', ':', $css);

        // number compression
        $css = preg_replace(
            '/([: ])0+(\.\d+?)0*((?:pt|pc|in|mm|cm|em|ex|px)\b|%)(?=[^\{]*[;\}])/',
            '$1$2$3',
            $css
        ); // "0.1em" to ".1em", "1.10em" to "1.1em"
        $css = preg_replace(
            '/([: ])\.(0)+((?:pt|pc|in|mm|cm|em|ex|px)\b|%)(?=[^\{]*[;\}])/',
            '$1$2',
            $css
        ); // ".0em" to "0"
        $css = preg_replace(
            '/([: ]0)0*(\.0*)?((?:pt|pc|in|mm|cm|em|ex|px)(?=[^\{]*[;\}])\b|%)/',
            '$1',
            $css
        ); // "0.0em" to "0"
        $css = preg_replace(
            '/([: ]\d+)(\.0*)((?:pt|pc|in|mm|cm|em|ex|px)(?=[^\{]*[;\}])\b|%)/',
            '$1$3',
            $css
        ); // "1.0em" to "1em"
        $css = preg_replace(
            '/([: ])0+(\d+|\d*\.\d+)((?:pt|pc|in|mm|cm|em|ex|px)(?=[^\{]*[;\}])\b|%)/',
            '$1$2$3',
            $css
        ); // "001em" to "1em"

        // shorten attributes (1em 1em 1em 1em -> 1em)
        $css = preg_replace(
            '/(?<![\w\-])((?:margin|padding|border|border-(?:width|radius)):)([\w\.]+)( \2)+(?=[;\}]| !)/',
            '$1$2',
            $css
        ); // "1em 1em 1em 1em" to "1em"
        $css = preg_replace(
            '/(?<![\w\-])((?:margin|padding|border|border-(?:width)):)([\w\.]+) ([\w\.]+) \2 \3(?=[;\}]| !)/',
            '$1$2 $3',
            $css
        ); // "1em 2em 1em 2em" to "1em 2em"

        // shorten colors
        $css = preg_replace(
            "/#([0-9a-fA-F]{1})\\1([0-9a-fA-F]{1})\\2([0-9a-fA-F]{1})\\3(?=[^\{]*[;\}])/",
            "#\\1\\2\\3",
            $css
        );

        // replace back protected strings
        $quote_back_cb = function ($match) use (&$quote_storage) {
            return $quote_storage[$match[1]];
        };

        $css = preg_replace_callback('/"STR(\d+)"/', $quote_back_cb, $css);
        return trim((string)$css);
    }

    /**
     * Callback for compress()
     *
     * Keeps short comments (< 5 chars) to maintain typical browser hacks
     *
     * @param string[] $matches
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    protected function commentCallback(array $matches): string
    {
        return strlen($matches[2]) > 4 ? '' : $matches[0];
    }

    /**
     * Callback for compress()
     *
     * Strips one line comments but makes sure it will not destroy url() constructs with slashes
     *
     * @param string[] $matches
     * @return string
     */
    protected function oneLineCommentCallback(array $matches): string
    {
        $line = $matches[0];

        $i = 0;
        $len = strlen($line);

        while ($i < $len) {
            $nextcom = strpos($line, '//', $i);
            $nexturl = stripos($line, 'url(', $i);

            if ($nextcom === false) {
                // no more comments, we're done
                $i = $len;
                break;
            }

            if ($nexturl === false || $nextcom < $nexturl) {
                // no url anymore, strip comment and be done
                $i = $nextcom;
                break;
            }

            // we have an upcoming url
            $end = strpos($line, ')', $nexturl);
            if ($end === false) {
                return $line;
            }
            $i = $end;
        }

        return substr($line, 0, $i);
    }
}
