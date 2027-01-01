<?php

namespace dokuwiki\HTTP;

use TestRequest;
use dokuwiki\Input\Input;
use dokuwiki\Session;

/**
 * Sends the browser to another address
 */
class Redirect
{
    /**
     * Send a HTTP redirect to the browser
     *
     * Works arround Microsoft IIS cookie sending bug. Exits the script.
     *
     * @link   http://support.microsoft.com/kb/q176113/
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $url url being directed to
     */
    public static function send($url)
    {
        $url = stripctl($url); // defend against HTTP Response Splitting

        /* @var Input $INPUT */
        global $INPUT;

        //are there any undisplayed messages? keep them in session for display
        global $MSG;
        if (isset($MSG) && count($MSG) && !defined('NOSESSION')) {
            Session::getInstance()->set('msg', $MSG);
        }

        // always close the session
        Session::getInstance()->close();

        // check if running on IIS < 6 with CGI-PHP
        if (
            $INPUT->server->has('SERVER_SOFTWARE') && $INPUT->server->has('GATEWAY_INTERFACE') &&
            (str_contains($INPUT->server->str('GATEWAY_INTERFACE'), 'CGI')) &&
            (preg_match('|^Microsoft-IIS/(\d)\.\d$|', trim($INPUT->server->str('SERVER_SOFTWARE')), $matches)) &&
            $matches[1] < 6
        ) {
            header('Refresh: 0;url=' . $url);
        } else {
            header('Location: ' . $url);
        }

        // no exits during unit tests
        if (defined('DOKU_UNITTEST')) {
            // pass info about the redirect back to the test suite
            $testRequest = TestRequest::getRunning();
            if ($testRequest !== null) {
                $testRequest->addData('send_redirect', $url);
            }
            return;
        }

        exit;
    }
}
