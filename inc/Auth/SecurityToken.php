<?php

namespace dokuwiki\Auth;

use dokuwiki\Input\Input;
use dokuwiki\PassHash;
use dokuwiki\Session;

/**
 * Token that protects the forms of users against requests from other sites
 */
class SecurityToken
{
    /**
     * Return a secret token to be used for CSRF attack prevention
     *
     * @return  string empty when no user is logged in or the request has no session
     * @link    http://en.wikipedia.org/wiki/Cross-site_request_forgery
     * @link    http://christ1an.blogspot.com/2007/04/preventing-csrf-efficiently.html
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function get()
    {
        /** @var Input $INPUT */
        global $INPUT;

        $user = $INPUT->server->str('REMOTE_USER');
        $session = Session::getInstance()->id();

        // CSRF checks are only for logged in users - do not generate for anonymous
        if (trim($user) == '' || trim($session) == '') return '';
        return PassHash::hmac('sha256', $session . "\n" . $user, auth_cookiesalt());
    }

    /**
     * Check the secret CSRF token
     *
     * @param null|string $token security token or null to read it from request variable
     * @return bool success if the token matched
     */
    public static function check($token = null)
    {
        /** @var Input $INPUT */
        global $INPUT;
        if (!$INPUT->server->str('REMOTE_USER')) return true; // no logged in user, no need for a check

        if (is_null($token)) $token = $INPUT->str('sectok');
        if (!hash_equals(self::get(), $token)) {
            msg('Security Token did not match. Possible CSRF attack.', -1);
            return false;
        }
        return true;
    }

    /**
     * Print a hidden form field with a secret CSRF token
     *
     * @param bool $print if true print the field, otherwise html of the field is returned
     * @return string html of hidden form field
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function showField($print = true)
    {
        $ret = '<div class="no"><input type="hidden" name="sectok" value="' . self::get() . '" /></div>' . "\n";
        if ($print) echo $ret;
        return $ret;
    }
}
