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
     * @param array<array<string, mixed>>|null $messages
     */
    public function __construct(private readonly Input $input, private readonly ?array $messages)
    {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $INPUT, $MSG;

        return new self($INPUT, $MSG);
    }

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
    public function send($url)
    {
        $url = stripctl($url); // defend against HTTP Response Splitting


        //are there any undisplayed messages? keep them in session for display
        if (isset($this->messages) && count($this->messages) && !defined('NOSESSION')) {
            Session::getInstance()->set('msg', $this->messages);
        }

        // always close the session
        Session::getInstance()->close();

        // check if running on IIS < 6 with CGI-PHP
        if (
            $this->input->server->has('SERVER_SOFTWARE') && $this->input->server->has('GATEWAY_INTERFACE') &&
            (str_contains($this->input->server->str('GATEWAY_INTERFACE'), 'CGI')) &&
            (preg_match('|^Microsoft-IIS/(\d)\.\d$|', trim($this->input->server->str('SERVER_SOFTWARE')), $matches)) &&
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
