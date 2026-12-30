<?php

namespace dokuwiki\Auth;

use Exception;
use dokuwiki\JWT;
use dokuwiki\Logger;
use dokuwiki\Session;

/**
 * Login with a token in the headers of the request
 */
class TokenLogin
{
    /**
     * Try a token login
     *
     * @return bool true if token login succeeded
     */
    public static function login()
    {
        global $USERINFO;
        global $INPUT;
        /** @var DokuWiki_Auth_Plugin $auth */
        global $auth;
        if (!$auth) return false;

        $headers = [];

        // try to get the headers from Apache
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                $headers = array_change_key_case($headers);
            }
        }

        // get the headers from $_SERVER
        if (!$headers) {
            foreach ($_SERVER as $key => $value) {
                if (str_starts_with($key, 'HTTP_')) {
                    // underscores in $_SERVER keys stand for dashes in the header name
                    $headers[strtolower(strtr(substr($key, 5), '_', '-'))] = $value;
                }
            }
        }

        // check authorization header
        if (isset($headers['authorization'])) {
            [$type, $token] = sexplode(' ', $headers['authorization'], 2);
            if ($type !== 'Bearer') $token = ''; // not the token we want
        }

        // check x-dokuwiki-token header
        if (isset($headers['x-dokuwiki-token'])) {
            $token = $headers['x-dokuwiki-token'];
        }

        if (empty($token)) return false;

        // check token
        try {
            $authtoken = JWT::validate($token);
        } catch (Exception $e) {
            Logger::debug('Token login failed: ' . $e->getMessage(), null, $e->getFile(), $e->getLine());
            msg(hsc($e->getMessage()), -1);
            return false;
        }

        // fetch user info from backend
        $user = $authtoken->getUser();
        $USERINFO = User::load($user)?->getData() ?? false;
        if (!$USERINFO) return false;

        // the code is correct, set up user
        $INPUT->server->set('REMOTE_USER', $user);
        $session = Session::getInstance();
        $session->set('auth', array_merge($session->get('auth', []), [
            'user' => $user,
            'pass' => 'nope',
            'info' => $USERINFO,
            'token' => $token,
        ]));

        return true;
    }
}
