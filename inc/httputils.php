<?php

/**
 * Utilities for handling HTTP related tasks
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\HTTP\CachedFile;
use dokuwiki\HTTP\ConditionalRequest;
use dokuwiki\HTTP\FileServer;
use dokuwiki\HTTP\RangeRequest;
use dokuwiki\HTTP\Response;

define('HTTP_MULTIPART_BOUNDARY', 'D0KuW1K1B0uNDARY');
define('HTTP_HEADER_LF', "\r\n");
define('HTTP_CHUNK_SIZE', 16 * 1024);

/**
 * Checks and sets HTTP headers for conditional HTTP requests
 *
 * @param int $timestamp lastmodified time of the cache file
 * @returns  void or exits with previously header() commands executed
 * @link     http://simonwillison.net/2003/Apr/23/conditionalGet/
 *
 * @author   Simon Willison <swillison@gmail.com>
 */
function http_conditionalRequest($timestamp)
{
    if (ConditionalRequest::fromRequest()->answer((int)$timestamp)) {
        exit;
    }
}

/**
 * Let the webserver send the given file via x-sendfile method
 *
 * @param string $file absolute path of file to send
 * @returns  void or exits with previous header() commands executed
 * @author Chris Smith <chris@jalakai.co.uk>
 *
 */
function http_sendfile($file)
{
    if (FileServer::fromConfig()->send((string)$file)) {
        exit;
    }
}

/**
 * Build the internal redirect URL for nginx's X-Accel-Redirect header
 *
 * Construct a request path from a given file path that nginx can resolve to the file through an `internal` location.
 * A. Files inside the DokuWiki installation are returned as relative paths.
 * B. Standard data directory paths are returned as /data/* paths regardless of their actual location (reconfigured
 *    savedir or mediadir).
 * C. Paths outside the DokuWiki installation are returned with a /_x_accel_redirect/ prefix
 *
 * Nginx admins need to configure appropriate internal location mappings.
 *
 * @param string $file absolute path of the file to send
 * @return string the relative URL for the X-Accel-Redirect header
 */
function http_xaccel_url($file)
{
    return FileServer::fromConfig()->accelUrl((string)$file);
}

/**
 * Send file contents supporting rangeRequests
 *
 * This function exits the running script
 *
 * @param resource $fh - file handle for an already open file
 * @param int $size - size of the whole file
 * @param string $mime - MIME type of the file
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function http_rangeRequest($fh, $size, $mime)
{
    RangeRequest::fromRequest()->send($fh, (int)$size, (string)$mime);

    // everything should be done here, exit (or return if testing)
    if (defined('SIMPLE_TEST')) {
        return;
    }
    exit;
}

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
function http_gzip_valid($uncompressed_file)
{
    return CachedFile::updateGzip((string)$uncompressed_file);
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
function http_cached($cache, $cache_ok)
{
    if (CachedFile::fromConfig()->send((string)$cache, (bool)$cache_ok)) {
        exit;
    }
}

/**
 * Cache content and print it
 *
 * @param string $file file name
 * @param string $content
 */
function http_cached_finish($file, $content)
{
    CachedFile::fromConfig()->store((string)$file, (string)$content);
}

/**
 * Fetches raw, unparsed POST data
 *
 * @return string
 */
function http_get_raw_post_data()
{
    static $postData = null;
    if ($postData === null) {
        $postData = file_get_contents('php://input');
    }
    return $postData;
}

/**
 * Set the HTTP response status and takes care of the used PHP SAPI
 *
 * Inspired by CodeIgniter's set_status_header function
 *
 * @param int $code
 * @param string $text
 */
function http_status($code = 200, $text = '')
{
    Response::fromRequest()->status((int)$code, (string)$text);
}
