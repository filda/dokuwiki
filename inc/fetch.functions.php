<?php

use dokuwiki\Media\Fetch;

/**
 * The functions of lib/exe/fetch.php, kept for plugins such as dw2pdf
 * (not included by other parts of dokuwiki)
 */

/**
 * Set headers and send the file to the client
 *
 * The $cache parameter influences how long files may be kept in caches, the $public parameter
 * influences if this caching may happen in public proxis or in the browser cache only FS#2734
 *
 * This function will abort the current script when a 304 is sent or file sending is handled
 * through x-sendfile
 *
 * @param string $file local file to send
 * @param string $mime mime type of the file
 * @param bool $dl set to true to force a browser download
 * @param int $cache remaining cache time in seconds (-1 for $conf['cache'], 0 for no-cache)
 * @param bool $public is this a public ressource or a private one?
 * @param string|null $orig original file to send - the file name will be used for the Content-Disposition
 * @param array<string, string|string[]> $csp The ContentSecurityPolicy to send
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Ben Coburn <btcoburn@silicodon.net>
 * @author Gerry Weissbach <dokuwiki@gammaproduction.de>
 * @return void
 *
 */
function sendFile($file, $mime, $dl, $cache, $public = false, $orig = null, $csp = [])
{
    Fetch::sendFile((string)$file, (string)$mime, (bool)$dl, (int)$cache, (bool)$public, $orig, (array)$csp);
}

/**
 * Try an rfc2231 compatible encoding. This ensures correct
 * interpretation of filenames outside of the ASCII set.
 * This seems to be needed for file names with e.g. umlauts that
 * would otherwise decode wrongly in IE.
 *
 * There is no additional checking, just the encoding and setting the key=value for usage in headers
 *
 * @author Gerry Weissbach <gerry.w@gammaproduction.de>
 * @param string $name      name of the field to be set in the header() call
 * @param string $value     value of the field to be set in the header() call
 * @param string $charset   used charset for the encoding of value
 * @param string $lang      language used.
 * @return string           in the format " name=value" for values WITHOUT special characters
 * @return string           in the format " name*=charset'lang'value" for values WITH special characters
 */
function rfc2231_encode($name, $value, $charset = 'utf-8', $lang = 'en')
{
    return Fetch::rfc2231Encode((string)$name, (string)$value, $charset, $lang);
}

/**
 * Check for media for preconditions and return correct status code
 *
 * READ: MEDIA, CACHE
 * WRITE: MEDIA, FILE, array( STATUS, STATUSMESSAGE )
 *
 * @author Gerry Weissbach <gerry.w@gammaproduction.de>
 *
 * @param string $media  reference to the media id
 * @param string $file   reference to the file variable
 * @param string $rev
 * @param int    $width
 * @param int    $height
 * @return array{int, string|null} as array(STATUS, STATUSMESSAGE)
 */
function checkFileStatus(&$media, &$file, $rev = '', $width = 0, $height = 0)
{
    global $CACHE, $INPUT;

    $fetch = new Fetch(
        (string)$media,
        (int)($CACHE ?? -1),
        (int)$width,
        (int)$height,
        false,
        (string)$rev,
        $INPUT->str('tok')
    );
    $status = $fetch->checkFileStatus();
    $media = $fetch->getMedia();
    $file = $fetch->getFile() ?? $file;
    return $status;
}

/**
 * Returns the wanted cachetime in seconds
 *
 * Resolves named constants
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $cache
 * @return int cachetime in seconds
 */
function calc_cache($cache)
{
    return Fetch::calcCache((string)$cache);
}
