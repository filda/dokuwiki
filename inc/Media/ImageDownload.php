<?php

namespace dokuwiki\Media;

use dokuwiki\HTTP\DokuHTTPClient;

/**
 * Downloads external images into the cache
 */
class ImageDownload
{
    /**
     * Download a remote file and return local filename
     *
     * returns false if download fails. Uses cached file if available and
     * wanted
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     * @author  Pavel Vitis <Pavel.Vitis@seznam.cz>
     *
     * @param string $url
     * @param string $ext   extension
     * @param int    $cache cachetime in seconds
     * @return false|string path to cached file
     */
    public static function get($url, $ext, $cache)
    {
        global $conf;

        // if no cache or fetchsize just redirect
        if ($cache == 0)           return false;
        if (!$conf['fetchsize']) return false;

        $local = getCacheName(strtolower($url), ".media.$ext");
        $mtime = @filemtime($local); // 0 if not exists

        //decide if download needed:
        if (
            ($mtime == 0) || // cache does not exist
            ($cache != -1 && $mtime < time() - $cache) // 'recache' and cache has expired
        ) {
            if (self::download($url, $local)) {
                return $local;
            }
            return false;
        }

        //if cache exists use it else
        if ($mtime) return $local;

        //else return false
        return false;
    }

    /**
     * Download image files
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $url
     * @param string $file path to file in which to put the downloaded content
     * @return bool
     */
    public static function download($url, $file)
    {
        global $conf;
        $http = new DokuHTTPClient();
        $http->keep_alive = false; // we do single ops here, no need for keep-alive

        $http->max_bodysize = $conf['fetchsize'];
        $http->timeout = 25; //max. 25 sec
        $http->header_regexp = '!\r\nContent-Type: image/(jpe?g|gif|png)!i';

        $data = $http->get($url);
        if (!$data) return false;

        $fileexists = file_exists($file);
        $fp = @fopen($file, "w");
        if (!$fp) return false;
        fwrite($fp, $data);
        fclose($fp);
        if (!$fileexists && $conf['fperm']) chmod($file, $conf['fperm']);

        // check if it is really an image
        $info = @getimagesize($file);
        if (!$info) {
            @unlink($file);
            return false;
        }

        return true;
    }
}
