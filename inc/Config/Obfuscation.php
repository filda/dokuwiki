<?php

namespace dokuwiki\Config;

/**
 * Hides config values such as passwords from a quick look
 */
class Obfuscation
{
    /**
     * obscure config data so information isn't plain text
     *
     * @param string       $str     data to be encoded
     * @param string       $code    encoding method, values: plain, base64, uuencode.
     * @return string               the encoded value
     */
    public static function encode($str, $code)
    {
        return match ($code) {
            'base64' => '<b>' . base64_encode($str),
            'uuencode' => '<u>' . convert_uuencode($str),
            default => $str,
        };
    }

    /**
     * return obscured data as plain text
     *
     * @param  string      $str   encoded data
     * @return string             plain text
     */
    public static function decode($str)
    {
        return match (substr($str, 0, 3)) {
            '<b>' => base64_decode(substr($str, 3)),
            '<u>' => convert_uudecode(substr($str, 3)),
            // not encoded (or unknown)
            default => $str,
        };
    }
}
