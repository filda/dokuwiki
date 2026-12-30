<?php

namespace dokuwiki\Auth;

use dokuwiki\Input\Input;

/**
 * Identifies the browser of a session
 */
class BrowserId
{
    /**
     * Builds a pseudo UID from browser and IP data
     *
     * This is neither unique nor unfakable - still it adds some
     * security. Using the first part of the IP makes sure
     * proxy farms like AOLs are still okay.
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @return  string  a SHA256 sum of various browser headers
     */
    public static function get()
    {
        /* @var Input $INPUT */
        global $INPUT;

        $ip = clientIP(true);
        // convert IP string to packed binary representation
        $pip = inet_pton($ip);

        $uid = implode("\n", [
            $INPUT->server->str('HTTP_USER_AGENT'),
            $INPUT->server->str('HTTP_ACCEPT_LANGUAGE'),
            substr($pip, 0, strlen($pip) / 2), // use half of the IP address (works for both IPv4 and IPv6)
        ]);
        return hash('sha256', $uid);
    }
}
