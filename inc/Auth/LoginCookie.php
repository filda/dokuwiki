<?php

namespace dokuwiki\Auth;

/**
 * The cookie that keeps the user logged in
 */
class LoginCookie
{
    /**
     * Returns the user, (encrypted) password and sticky bit from cookie
     *
     * @returns array
     */
    public static function get()
    {
        if (!isset($_COOKIE[DOKU_COOKIE])) {
            return [null, null, null];
        }
        [$user, $sticky, $pass] = sexplode('|', $_COOKIE[DOKU_COOKIE], 3, '');
        $sticky = (bool) $sticky;
        $pass   = base64_decode($pass);
        $user   = base64_decode($user);
        return [$user, $sticky, $pass];
    }
}
