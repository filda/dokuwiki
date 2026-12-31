<?php

namespace dokuwiki\Media;

use dokuwiki\PassHash;

/**
 * Token for the addresses of resized and external images
 */
class FetchToken
{
    /**
     * Calculate a token to be used to verify fetch requests for resized or
     * cropped images have been internally generated - and prevent external
     * DDOS attacks via fetch
     *
     * @author Christopher Smith <chris@jalakai.co.uk>
     *
     * @param string  $id    id of the image
     * @param int     $w     resize/crop width
     * @param int     $h     resize/crop height
     * @return string token or empty string if no token required
     */
    public static function get($id, $w, $h)
    {
        // token is only required for modified images
        if ($w || $h || MediaSource::isExternal($id)) {
            $token = $id;
            if ($w) $token .= '.' . $w;
            if ($h) $token .= '.' . $h;

            return substr(PassHash::hmac('md5', $token, auth_cookiesalt()), 0, 6);
        }

        return '';
    }
}
