<?php

namespace dokuwiki\HTTP;

/**
 * Sends resource files from the cache
 */
class CachedFile
{
    /**
     * Check for a gzipped version and create if necessary
     *
     * return true if there exists a gzip version of the uncompressed file
     * (samepath/samefilename.sameext.gz) created after the uncompressed file
     *
     * @param string $uncompressed_file
     * @return bool
     * @author Chris Smith <chris.eureka@jalakai.co.uk>
     *
     */
    public static function updateGzip($uncompressed_file)
    {
        if (!DOKU_HAS_GZIP) return false;

        $gzip = $uncompressed_file . '.gz';
        if (filemtime($gzip) < filemtime($uncompressed_file)) {    // filemtime returns false (0) if file doesn't exist
            return copy($uncompressed_file, 'compress.zlib://' . $gzip);
        }

        return true;
    }

    /**
     * Set HTTP headers and echo cachefile, if useable
     *
     * This function handles output of cacheable resource files. It ses the needed
     * HTTP headers. If a useable cache is present, it is passed to the web server
     * and the script is terminated.
     *
     * @param string $cache cache file name
     * @param bool $cache_ok if cache can be used
     */
    public static function send($cache, $cache_ok)
    {
        global $conf;

        // check cache age & handle conditional request
        // since the resource files are timestamped, we can use a long max age: 1 year
        header('Cache-Control: public, max-age=31536000');
        header('Pragma: public');
        if ($cache_ok) {
            ConditionalRequest::send(filemtime($cache));
            if ($conf['allowdebug']) header("X-CacheUsed: $cache");

            // finally send output
            if ($conf['gzip_output'] && self::updateGzip($cache)) {
                header('Vary: Accept-Encoding');
                header('Content-Encoding: gzip');
                readfile($cache . ".gz");
            } else {
                FileServer::send($cache);
                readfile($cache);
            }
            exit;
        }

        ConditionalRequest::send(time());
    }

    /**
     * Cache content and print it
     *
     * @param string $file file name
     * @param string $content
     */
    public static function store($file, $content)
    {
        global $conf;

        // save cache file
        io_saveFile($file, $content);
        if (DOKU_HAS_GZIP) io_saveFile("$file.gz", $content);

        // finally send output
        if ($conf['gzip_output'] && DOKU_HAS_GZIP) {
            header('Vary: Accept-Encoding');
            header('Content-Encoding: gzip');
            echo gzencode($content, 9, FORCE_GZIP);
        } else {
            echo $content;
        }
    }
}
