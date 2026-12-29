<?php

namespace dokuwiki\Css;

/**
 * Helper class to abstract loading of css/less files
 *
 * @author Chris Smith <chris@jalakai.co.uk>
 */
class CssFile
{
    /** @var string base url location of the CSS/Less file */
    protected string $location = '';
    protected ?string $relative_path = null;

    /**
     * @param string $filepath file system path to the CSS/Less file
     */
    public function __construct(protected readonly string $filepath)
    {
    }

    /**
     * Load the contents of the css/less file and adjust any relative paths/urls (relative to this file) to be
     * relative to the dokuwiki root: the web root (DOKU_BASE) for most files; the file system root (DOKU_INC)
     * for less files.
     *
     * @param string $location base url for this file
     * @return string the CSS/Less contents of the file
     */
    public function load(string $location = ''): string
    {
        if (!file_exists($this->filepath)) {
            return '';
        }

        $css = (string)io_readFile($this->filepath);
        if (!$location) {
            return $css;
        }

        $this->location = $location;

        $css = preg_replace_callback('#(url\( *)([\'"]?)(.*?)(\2)( *\))#', $this->replacements(...), $css);
        return (string)preg_replace_callback('#(@import\s+)([\'"])(.*?)(\2)#', $this->replacements(...), (string)$css);
    }

    /**
     * Get the relative file system path of this file, relative to dokuwiki's root folder, DOKU_INC
     *
     * @return string   relative file system path
     */
    protected function getRelativePath(): string
    {
        if (is_null($this->relative_path)) {
            $basedir = [DOKU_INC];

            // during testing, files may be found relative to a second base dir, TMP_DIR
            if (defined('DOKU_UNITTEST')) {
                $basedir[] = (string)realpath(TMP_DIR);
            }

            $basedir = array_map(preg_quote_cb(...), $basedir);
            $regex = '/^(' . implode('|', $basedir) . ')/';
            $this->relative_path = (string)preg_replace($regex, '', dirname($this->filepath));
        }

        return $this->relative_path;
    }

    /**
     * preg_replace callback to adjust relative urls from relative to this file to relative
     * to the appropriate dokuwiki root location as described in the code
     *
     * @param string[] $match see http://php.net/preg_replace_callback
     * @return string   see http://php.net/preg_replace_callback
     */
    protected function replacements(array $match): string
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
