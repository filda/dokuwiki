<?php

namespace dokuwiki\Auth;

use Exception;
use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Input\Input;
use dokuwiki\Ip;
use dokuwiki\Session;

/**
 * Login with a password or the cookie and the logout
 */
class Login
{
    /**
     * This tries to login the user based on the sent auth credentials
     *
     * The authentication works like this: if a username was given
     * a new login is assumed and user/password are checked. If they
     * are correct the password is encrypted with blowfish and stored
     * together with the username in a cookie - the same info is stored
     * in the session, too. Additonally a browserID is stored in the
     * session.
     *
     * If no username was given the cookie is checked: if the username,
     * crypted password and browserID match between session and cookie
     * no further testing is done and the user is accepted
     *
     * If a cookie was found but no session info was availabe the
     * blowfish encrypted password from the cookie is decrypted and
     * together with username rechecked by calling this function again.
     *
     * On a successful login $_SERVER[REMOTE_USER] and $USERINFO
     * are set.
     *
     * @param string $user Username
     * @param string $pass Cleartext Password
     * @param bool $sticky Cookie should not expire
     * @param bool $silent Don't show error on bad auth
     * @return bool true on successful auth
     * @throws Exception
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function login($user, $pass, $sticky = false, $silent = false)
    {
        global $USERINFO;
        global $conf;
        global $lang;
        /* @var AuthPlugin $auth */
        global $auth;
        /* @var Input $INPUT */
        global $INPUT;

        if (!$auth instanceof AuthPlugin) return false;

        if (!empty($user)) {
            //usual login
            if (!empty($pass)) usleep(random_int(0, 250)); // add a random delay to prevent timing attacks #4491
            if (!empty($pass) && $auth->checkPass($user, $pass)) {
                // make logininfo globally available
                $INPUT->server->set('REMOTE_USER', $user);
                $secret                 = auth_cookiesalt(!$sticky, true); //bind non-sticky to session
                self::setCookie($user, auth_encrypt($pass, $secret), $sticky);
                return true;
            }
            //invalid credentials - log off
            if (!$silent) {
                http_status(403, 'Login failed');
                msg($lang['badlogin'], -1);
            }
            self::logoff();
            return false;
        }
        // read cookie information
        [$user, $sticky, $pass] = LoginCookie::get();
        if ($user && $pass) {
            // we got a cookie - see if we can trust it

            // get session info
            if (Session::getInstance()->has('auth')) {
                $session = Session::getInstance()->get('auth');
                if (
                    isset($session['user']) &&
                    isset($session['pass']) &&
                    $auth->useSessionCache($user) &&
                    ($session['time'] >= @filemtime($conf['cachedir'] . '/sessionpurge')) &&
                    ($session['time'] >= time() - $conf['auth_security_timeout']) &&
                    ($session['user'] === $user) &&
                    ($session['pass'] === sha1($pass)) && //still crypted
                    ($session['buid'] === auth_browseruid())
                ) {
                    // he has session, cookie and browser right - let him in
                    $INPUT->server->set('REMOTE_USER', $user);
                    $USERINFO = $session['info']; //FIXME move all references to session
                    return true;
                }
            }
            // no we don't trust it yet - recheck pass but silent
            $secret = auth_cookiesalt(!$sticky, true); //bind non-sticky to session
            $pass   = auth_decrypt($pass, $secret);
            return self::login($user, $pass, $sticky, true);
        }
        //just to be sure
        self::logoff(true);
        return false;
    }

    /**
     * Log out the current user
     *
     * This clears all authentication data and thus log the user
     * off. It also clears session data.
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param bool $keepbc - when true, the breadcrumb data is not cleared
     */
    public static function logoff($keepbc = false)
    {
        global $conf;
        global $USERINFO;
        /* @var AuthPlugin $auth */
        global $auth;
        /* @var Input $INPUT */
        global $INPUT;

        // logOff() methods of auth plugins write to $_SESSION and need an open session
        $session = Session::getInstance();
        $session->open();

        $data = $session->get('auth');
        if (is_array($data)) {
            unset($data['user'], $data['pass'], $data['info']);
            $session->set('auth', $data);
        }
        if (!$keepbc && $session->has('bc')) {
            $session->set('bc', null);
        }
        $INPUT->server->remove('REMOTE_USER');
        $USERINFO = null; //FIXME

        if (isset($_COOKIE[DOKU_COOKIE])) {
            $cookieDir = empty($conf['cookiedir']) ? DOKU_REL : $conf['cookiedir'];
            setcookie(DOKU_COOKIE, '', [
                'expires' => time() - 600000,
                'path' => $cookieDir,
                'secure' => ($conf['securecookie'] && Ip::isSsl()),
                'httponly' => true,
                'samesite' => $conf['samesitecookie'] ?: null, // null means browser default
            ]);
        }

        if ($auth instanceof AuthPlugin) {
            $auth->logOff();
        }
    }

    /**
     * Set the authentication cookie and add user identification data to the session
     *
     * @param string  $user       username
     * @param string  $pass       encrypted password
     * @param bool    $sticky     whether or not the cookie will last beyond the session
     * @return bool
     */
    public static function setCookie($user, $pass, $sticky)
    {
        global $conf;
        /* @var AuthPlugin $auth */
        global $auth;
        global $USERINFO;

        if (!$auth instanceof AuthPlugin) return false;
        $USERINFO = User::load($user)?->getData() ?? false;

        // set cookie
        $cookie    = base64_encode($user) . '|' . ((int) $sticky) . '|' . base64_encode($pass);
        $cookieDir = empty($conf['cookiedir']) ? DOKU_REL : $conf['cookiedir'];
        $time      = $sticky ? (time() + 60 * 60 * 24 * 365) : 0; //one year
        setcookie(DOKU_COOKIE, $cookie, [
            'expires' => $time,
            'path' => $cookieDir,
            'secure' => ($conf['securecookie'] && Ip::isSsl()),
            'httponly' => true,
            'samesite' => $conf['samesitecookie'] ?: null, // null means browser default
        ]);

        // set session
        $session = Session::getInstance();
        $session->set('auth', array_merge($session->get('auth', []), [
            'user' => $user,
            'pass' => sha1($pass),
            'buid' => auth_browseruid(),
            'info' => $USERINFO,
            'time' => time(),
        ]));

        return true;
    }
}
