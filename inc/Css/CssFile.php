<?php

namespace dokuwiki\Css;

/**
 * Helper class to abstract loading of css/less files
 *
 * @author Chris Smith <chris@jalakai.co.uk>
 */
class CssFile
{
    protected $filepath;             // file system path to the CSS/Less file
    protected $location;             // base url location of the CSS/Less file
    protected $relative_path;

    public function __construct($file)
    {
        $this->filepath = $file;
    }

    /**
     * Load the contents of the css/less file and adjust any relative paths/urls (relative to this file) to be
     * relative to the dokuwiki root: the web root (DOKU_BASE) for most files; the file system root (DOKU_INC)
     * for less files.
     *
     * @param string $location base url for this file
     * @return string the CSS/Less contents of the file
     */
    public function load($location = '')
    {
        if (!file_exists($this->filepath)) return '';

        $css = io_readFile($this->filepath);
        if (!$location) return $css;

        $this->location = $location;

        $css = preg_replace_callback('#(url\( *)([\'"]?)(.*?)(\2)( *\))#', $this->replacements(...), $css);
        $css = preg_replace_callback('#(@import\s+)([\'"])(.*?)(\2)#', $this->replacements(...), $css);

        return $css;
    }

    /**
     * Get the relative file system path of this file, relative to dokuwiki's root folder, DOKU_INC
     *
     * @return string   relative file system path
     */
    protected function getRelativePath()
    {

        if (is_null($this->relative_path)) {
            $basedir = [DOKU_INC];

            // during testing, files may be found relative to a second base dir, TMP_DIR
            if (defined('DOKU_UNITTEST')) {
                $basedir[] = realpath(TMP_DIR);
            }

            $basedir = array_map(preg_quote_cb(...), $basedir);
            $regex = '/^(' . implode('|', $basedir) . ')/';
            $this->relative_path = preg_replace($regex, '', dirname($this->filepath));
        }

        return $this->relative_path;
    }

    /**
     * preg_replace callback to adjust relative urls from relative to this file to relative
     * to the appropriate dokuwiki root location as described in the code
     *
     * @param array $match see http://php.net/preg_replace_callback
     * @return string   see http://php.net/preg_replace_callback
     */
    public function replacements($match)
    {

        if (preg_match('#^(/|data:|https?://)#', $match[3])) { // not a relative url? - no adjustment required
            return $match[0];
        }
        if (str_ends_with($match[3], '.less')) { // a less file import? - requires a file system location
            if ($match[3][0] != '/') {
                $match[3] = $this->getRelativePath() . '/' . $match[3];
            }
        } else { // everything else requires a url adjustment
            $match[3] = $this->location . $match[3];
        }

        return implode('', array_slice($match, 1));
    }
}
