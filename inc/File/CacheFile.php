<?php

namespace dokuwiki\File;

/**
 * The names of the cache files
 */
class CacheFile
{
    /**
     * Returns the name of a cachefile from given data
     *
     * The needed directory is created by this function!
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $data  This data is used to create a unique md5 name
     * @param string $ext   This is appended to the filename if given
     * @return string       The filename of the cachefile
     */
    public static function getPath($data, $ext = '')
    {
        global $conf;
        $md5  = md5($data);
        $file = $conf['cachedir'] . '/' . $md5[0] . '/' . $md5 . $ext;
        io_makeFileDir($file);
        return $file;
    }
}
