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
     * @param string $code encoding method, values: plain, base64, uuencode.
     */
    public static function encode(string $str, string $code): string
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
     * @return string|false false when the data are damaged
     */
    public static function decode(string $str): string|false
    {
        return match (substr($str, 0, 3)) {
            '<b>' => base64_decode(substr($str, 3)),
            '<u>' => convert_uudecode(substr($str, 3)),
            // not encoded (or unknown)
            default => $str,
        };
    }
}
