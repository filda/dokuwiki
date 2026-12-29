<?php

/**
 * DokuWiki StyleSheet creator
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Css\Compressor;
use dokuwiki\Css\CssFile;
use dokuwiki\Css\LessCompiler;
use dokuwiki\Css\LessException;
use dokuwiki\Css\StyleSheet;

if (!defined('DOKU_INC')) define('DOKU_INC', __DIR__ . '/../../');
if (!defined('NOSESSION')) define('NOSESSION', true); // we do not use a session or authentication here (better caching)
if (!defined('DOKU_DISABLE_GZIP_OUTPUT')) define('DOKU_DISABLE_GZIP_OUTPUT', 1); // we gzip ourself here
if (!defined('NL')) define('NL', "\n");
require_once(DOKU_INC . 'inc/init.php');

// Main (don't run when UNIT test)
if (!defined('SIMPLE_TEST')) {
    header('Content-Type: text/css; charset=utf-8');
    StyleSheet::fromRequest()->out();
}

// kept for plugins and templates that load this file for its functions, such as dw2pdf

/**
 * Uses phpless to parse LESS in our CSS
 *
 * shows the error and exits when LESS compilation fails
 *
 * @param string $css
 * @return string
 */
function css_parseless($css)
{
    global $conf;

    try {
        return (new LessCompiler(!$conf['compress']))->parseLess((string)$css);
    } catch (LessException $e) {
        echo $e->toCss();
        exit;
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
function css_applystyle($css, $replacements)
{
    return (new LessCompiler())->applyStyle((string)$css, (array)$replacements);
}

/**
 * Loads a given file and fixes relative URLs with the
 * given location prefix
 *
 * @param string $file file system path
 * @param string $location
 * @return string
 */
function css_loadfile($file, $location = '')
{
    return (new CssFile((string)$file))->load((string)$location);
}

/**
 * Very simple CSS optimizer
 *
 * @param string $css
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function css_compress($css)
{
    return (new Compressor())->compress((string)$css);
}
