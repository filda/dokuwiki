<?php

namespace dokuwiki\Auth;

/**
 * Encodes user and group names for the ACL file
 */
class NameEncoder
{
    /**
     * Encode ASCII special chars
     *
     * Some auth backends allow special chars in their user and groupnames
     * The special chars are encoded with this function. Only ASCII chars
     * are encoded UTF-8 multibyte are left as is (different from usual
     * urlencoding!).
     *
     * Decoding can be done with rawurldecode
     *
     * @author Andreas Gohr <gohr@cosmocode.de>
     * @see rawurldecode()
     *
     * @param string $name
     * @param bool $skip_group
     * @return string
     */
    public static function encode($name, $skip_group = false)
    {
        global $cache_authname;
        $cache =& $cache_authname;
        $name  = (string) $name;

        // never encode wildcard FS#1955
        if ($name == '%USER%') return $name;
        if ($name == '%GROUP%') return $name;

        if (!isset($cache[$name][$skip_group])) {
            if ($skip_group && $name[0] == '@') {
                $cache[$name][$skip_group] = '@' . preg_replace_callback(
                    '/([\x00-\x2f\x3a-\x40\x5b-\x60\x7b-\x7f])/',
                    self::encodeMatch(...),
                    substr($name, 1)
                );
            } else {
                $cache[$name][$skip_group] = preg_replace_callback(
                    '/([\x00-\x2f\x3a-\x40\x5b-\x60\x7b-\x7f])/',
                    self::encodeMatch(...),
                    $name
                );
            }
        }

        return $cache[$name][$skip_group];
    }

    /**
     * callback encodes the matches
     *
     * @param array $matches first complete match, next matching subpatterms
     * @return string
     */
    public static function encodeMatch($matches)
    {
        return '%' . dechex(ord(substr($matches[1], -1)));
    }
}
