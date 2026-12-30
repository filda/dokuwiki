<?php

namespace dokuwiki\Auth;

/**
 * Encodes user and group names for the ACL file
 */
class NameEncoder
{
    /**
     * Encode the special characters of ASCII
     *
     * Some auth backends allow special characters in names. Other than in urlencode(), UTF-8
     * characters stay as they are. rawurldecode() decodes the name. The wildcards %USER% and
     * %GROUP% are never encoded.
     *
     * @param string $name
     * @param bool $skipGroup true to keep the @ at the beginning of a group
     * @return string
     */
    public static function encode(string $name, bool $skipGroup = false): string
    {
        if ($name === '%USER%' || $name === '%GROUP%') {
            return $name;
        }

        $prefix = $skipGroup && str_starts_with($name, '@') ? '@' : '';
        return $prefix . preg_replace_callback(
            '/([\x00-\x2f\x3a-\x40\x5b-\x60\x7b-\x7f])/',
            self::encodeMatch(...),
            substr($name, strlen($prefix))
        );
    }

    /**
     * Encode the matched character
     *
     * @param string[] $matches
     * @return string
     */
    public static function encodeMatch(array $matches): string
    {
        return '%' . dechex(ord($matches[1]));
    }
}
