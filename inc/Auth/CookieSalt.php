<?php

namespace dokuwiki\Auth;

use dokuwiki\Session;

/**
 * The secret that encrypts the password in the login cookie
 */
class CookieSalt
{
    /**
     * Creates a random key to encrypt the password in cookies
     *
     * This function tries to read the password for encrypting
     * cookies from $conf['metadir'].'/_htcookiesalt'
     * if no such file is found a random key is created and
     * and stored in this file.
     *
     * @param bool $addsession if true, the sessionid is added to the salt
     * @param bool $secure if security is more important than keeping the old value
     * @return  string
     * @throws Exception
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function get($addsession = false, $secure = false)
    {
        if (defined('SIMPLE_TEST')) {
            return 'test';
        }
        global $conf;
        $file = $conf['metadir'] . '/_htcookiesalt';
        if ($secure || !file_exists($file)) {
            $file = $conf['metadir'] . '/_htcookiesalt2';
        }
        $salt = io_readFile($file);
        if (empty($salt)) {
            $salt = bin2hex(auth_randombytes(64));
            io_saveFile($file, $salt);
        }
        if ($addsession) {
            $salt .= Session::getInstance()->id();
        }
        return $salt;
    }
}
