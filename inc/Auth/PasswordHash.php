<?php

namespace dokuwiki\Auth;

use dokuwiki\PassHash;

/**
 * Creates and verifies password hashes
 */
class PasswordHash
{
    /**
     * Encrypts a password using the given method and salt
     *
     * If the selected method needs a salt and none was given, a random one
     * is chosen.
     *
     * You can pass null as the password to create an unusable hash.
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $clear The clear text password
     * @param string $method The hashing method
     * @param string $salt A salt, null for random
     * @return  string  The crypted password
     */
    public static function create($clear, $method = '', $salt = null)
    {
        global $conf;

        if ($clear === null) {
            return DOKU_UNUSABLE_PASSWORD;
        }

        if (empty($method)) $method = $conf['passcrypt'];

        $pass = new PassHash();
        $call = 'hash_' . $method;

        if (!method_exists($pass, $call)) {
            msg("Unsupported crypt method $method", -1);
            return false;
        }

        return $pass->$call($clear, $salt);
    }

    /**
     * Verifies a cleartext password against a crypted hash
     *
     * @param string $clear The clear text password
     * @param string $crypt The hash to compare with
     * @return bool true if both match
     * @throws Exception
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function verify($clear, $crypt)
    {
        if ($crypt === DOKU_UNUSABLE_PASSWORD) {
            return false;
        }

        $pass = new PassHash();
        return $pass->verify_hash($clear, $crypt);
    }
}
