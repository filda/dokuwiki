<?php

namespace dokuwiki\HTTP;

/**
 * The HTTP response
 */
class Response
{
    /**
     * Set the HTTP response status and takes care of the used PHP SAPI
     *
     * Inspired by CodeIgniter's set_status_header function
     *
     * @param int $code
     * @param string $text
     */
    public static function status($code = 200, $text = '')
    {
        global $INPUT;

        // reason phrases as known to PHP itself, see main/http_status_codes.h
        static $stati = [
            100 => 'Continue',
            101 => 'Switching Protocols',
            200 => 'OK',
            201 => 'Created',
            202 => 'Accepted',
            203 => 'Non-Authoritative Information',
            204 => 'No Content',
            205 => 'Reset Content',
            206 => 'Partial Content',
            300 => 'Multiple Choices',
            301 => 'Moved Permanently',
            302 => 'Found',
            303 => 'See Other',
            304 => 'Not Modified',
            305 => 'Use Proxy',
            307 => 'Temporary Redirect',
            308 => 'Permanent Redirect',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            402 => 'Payment Required',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            406 => 'Not Acceptable',
            407 => 'Proxy Authentication Required',
            408 => 'Request Timeout',
            409 => 'Conflict',
            410 => 'Gone',
            411 => 'Length Required',
            412 => 'Precondition Failed',
            413 => 'Request Entity Too Large',
            414 => 'Request-URI Too Long',
            415 => 'Unsupported Media Type',
            416 => 'Requested Range Not Satisfiable',
            417 => 'Expectation Failed',
            426 => 'Upgrade Required',
            428 => 'Precondition Required',
            429 => 'Too Many Requests',
            431 => 'Request Header Fields Too Large',
            451 => 'Unavailable For Legal Reasons',
            500 => 'Internal Server Error',
            501 => 'Not Implemented',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable',
            504 => 'Gateway Timeout',
            505 => 'HTTP Version Not Supported',
            506 => 'Variant Also Negotiates',
            511 => 'Network Authentication Required'
        ];

        if ($text == '' && isset($stati[$code])) {
            $text = $stati[$code];
        }

        // matches the cgi, cgi-fcgi and fpm-fcgi SAPIs
        if (str_contains(PHP_SAPI, 'cgi') || defined('SIMPLE_TEST')) {
            header("Status: {$code} {$text}", true, $code);
            return;
        }

        $protocol = $INPUT->server->str('SERVER_PROTOCOL');
        if ($protocol != 'HTTP/1.0') $protocol = 'HTTP/1.1';
        header("{$protocol} {$code} {$text}", true, $code);
    }
}
