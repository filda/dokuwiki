<?php

namespace dokuwiki\Config;

/**
 * The known file extensions and their MIME types
 */
class MimeTypes
{
    /**
     * Returns the (known) extension and mimetype of a given filename
     *
     * If $knownonly is true (the default), then only known extensions
     * are returned.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $file file name
     * @param bool   $knownonly
     * @return array with extension, mimetype and if it should be downloaded
     */
    public static function detect($file, $knownonly = true)
    {
        $mtypes = self::getAll();     // known mimetypes
        $ext    = strrpos($file, '.');
        if ($ext === false) {
            return [false, false, false];
        }
        $ext = strtolower(substr($file, $ext + 1));
        if (!isset($mtypes[$ext])) {
            if ($knownonly) {
                return [false, false, false];
            }
            return [$ext, 'application/octet-stream', true];
        }
        if ($mtypes[$ext][0] == '!') {
            return [$ext, substr($mtypes[$ext], 1), true];
        }
        return [$ext, $mtypes[$ext], false];
    }

    /**
     * returns a hash of mimetypes
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getAll()
    {
        static $mime = null;
        if (!$mime) {
            $mime = ConfigCascade::retrieve('mime', 'confToHash');
            $mime = array_filter($mime);
        }
        return $mime;
    }
}
