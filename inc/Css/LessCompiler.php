<?php

namespace dokuwiki\Css;

use LesserPHP\Lessc;

/**
 * Compiles the collected styles, which may contain LESS and placeholders of style.ini
 */
class LessCompiler
{
    public function __construct(protected readonly bool $keepComments = false)
    {
    }

    /**
     * Uses phpless to parse LESS in our CSS
     *
     * most of this function is error handling to show a nice useful error when
     * LESS compilation fails
     *
     * @param string $css
     * @return string
     * @throws LessException
     */
    public function parseLess(string $css): string
    {
        $less = new Lessc();
        $less->setImportDir([DOKU_INC]);
        $less->setPreserveComments($this->keepComments);

        if (defined('DOKU_UNITTEST')) {
            $less->addImportDir(TMP_DIR);
        }

        try {
            return $less->compile($css);
        } catch (\Exception $e) {
            // get exception message
            $msg = str_replace(["\n", "\r", "'"], [], $e->getMessage());

            // try to use line number to find affected file
            if (preg_match('/line: (\d+)$/', $msg, $m)) {
                $msg = substr($msg, 0, -1 * strlen($m[0])); //remove useless linenumber
                $lno = (int)$m[1];

                // walk upwards to last include
                $lines = explode("\n", $css);
                for ($i = $lno - 1; $i >= 0; $i--) {
                    if (preg_match('/\/(\* XXXXXXXXX )(.*?)( XXXXXXXXX \*)\//', $lines[$i], $m)) {
                        // we found it, add info to message
                        $msg .= ' in ' . $m[2] . ' at line ' . ($lno - $i);
                        break;
                    }
                }
            }

            throw new LessException($msg, 0, $e);
        }
    }

    /**
     * Does placeholder replacements in the style according to
     * the ones defined in a templates style.ini file
     *
     * This also adds the ini defined placeholders as less variables
     * (sans the surrounding __ and with a ini_ prefix)
     *
     * @param string $css
     * @param array<string, string> $replacements array(placeholder => value)
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function applyStyle(string $css, array $replacements): string
    {
        // we convert ini replacements to LESS variable names
        // and build a list of variable: value; pairs
        $less = '';
        foreach ($replacements as $key => $value) {
            $lkey = trim($key, '_');
            $lkey = '@ini_' . $lkey;
            $less .= "$lkey: $value;\n";

            $replacements[$key] = $lkey;
        }

        // we now replace all old ini replacements with LESS variables
        $css = strtr($css, $replacements);

        // now prepend the list of LESS variables as the very first thing
        return $less . $css;
    }
}
