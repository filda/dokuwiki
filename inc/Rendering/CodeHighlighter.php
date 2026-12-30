<?php

namespace dokuwiki\Rendering;

use GeSHi;

/**
 * Highlights source code with GeSHi
 */
class CodeHighlighter
{
    /**
     * Wrapper for GeSHi Code Highlighter, provides caching of its output
     *
     * @param string $code source code to be highlighted
     * @param string $language language to provide highlighting
     * @param string $wrapper html element to wrap the returned highlighted text
     * @return string xhtml code
     *
     * @author Christopher Smith <chris@jalakai.co.uk>
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function highlight($code, $language, $wrapper = 'pre', ?array $options = null)
    {
        global $conf, $config_cascade, $INPUT;
        $language = strtolower($language);

        // remove any leading or trailing blank lines
        $code = preg_replace('/^\s*?\n|\s*?\n$/', '', $code);

        $optionsmd5 = md5(serialize($options));
        $cache = getCacheName($language . $code . $optionsmd5, ".code");
        $ctime = @filemtime($cache);
        if (
            $ctime && !$INPUT->bool('purge') &&
            $ctime > filemtime(DOKU_INC . 'vendor/composer/installed.json') &&  // libraries changed
            $ctime > filemtime(reset($config_cascade['main']['default']))
        ) { // dokuwiki changed
            $highlighted_code = io_readFile($cache, false);
        } else {
            $geshi = new GeSHi($code, $language);
            $geshi->set_encoding('utf-8');
            $geshi->enable_classes();
            $geshi->set_header_type(GESHI_HEADER_PRE);
            $geshi->set_link_target($conf['target']['extern']);
            if ($options !== null) {
                foreach ($options as $function => $params) {
                    if (is_callable([$geshi, $function])) {
                        $geshi->$function($params);
                    }
                }
            }

            // remove GeSHi's wrapper element (we'll replace it with our own later)
            // we need to use a GeSHi wrapper to avoid <BR> throughout the highlighted text
            $highlighted_code = trim(preg_replace('!^<pre[^>]*>|</pre>$!', '', $geshi->parse_code()), "\n\r");
            io_saveFile($cache, $highlighted_code);
        }

        // add a wrapper element if required
        if ($wrapper) {
            return "<$wrapper class=\"code $language\">$highlighted_code</$wrapper>";
        }
        return $highlighted_code;
    }
}
