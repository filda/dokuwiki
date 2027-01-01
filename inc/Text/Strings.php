<?php

namespace dokuwiki\Text;

use dokuwiki\Utf8\Clean;
use dokuwiki\Utf8\Conversion;
use dokuwiki\Utf8\PhpString;

/**
 * Small helpers for strings
 */
class Strings
{
    /**
     * Wrapper around htmlspecialchars()
     *
     * @param string $string the string being converted
     * @return string converted string
     * @author Andreas Gohr <andi@splitbrain.org>
     * @see    htmlspecialchars()
     *
     */
    public static function escape($string)
    {
        return htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');
    }

    /**
     * A safer explode for fixed length lists
     *
     * This works just like explode(), but will always return the wanted number of elements.
     * If the $input string does not contain enough elements, the missing elements will be
     * filled up with the $default value. If the input string contains more elements, the last
     * one will NOT be split up and will still contain $separator
     *
     * @param string $separator The boundary string
     * @param string $string The input string
     * @param int $limit The number of expected elements
     * @param mixed $default The value to use when filling up missing elements
     * @return array
     * @see explode
     */
    public static function explode($separator, $string, $limit, $default = null)
    {
        return array_pad(explode($separator, $string, $limit), $limit, $default);
    }

    /**
     * Checks if the given input is blank
     *
     * This is similar to empty() but will return false for "0".
     *
     * Please note: when you pass uninitialized variables, they will implicitly be created
     * with a NULL value without warning.
     *
     * To avoid this it's recommended to guard the call with isset like this:
     *
     * (isset($foo) && !blank($foo))
     * (!isset($foo) || blank($foo))
     *
     * @param $in
     * @param bool $trim Consider a string of whitespace to be blank
     * @return bool
     */
    public static function isBlank(&$in, $trim = false)
    {
        if (is_null($in)) return true;
        if (is_array($in)) return $in === [];
        if ($in === "\0") return true;
        if ($trim && trim($in) === '') return true;
        if ((string) $in !== '') return false;
        return empty($in);
    }

    /**
     * strips control characters (<32) from the given string
     *
     * @param string $string being stripped
     * @return string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function stripControl($string)
    {
        return preg_replace('/[\x00-\x1F]+/s', '', $string);
    }

    /**
     * convert line ending to unix format
     *
     * also makes sure the given text is valid UTF-8
     *
     * @param string $text
     * @return string
     * @see    formText() for 2crlf conversion
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function clean($text)
    {
        $text = preg_replace("/(\015\012)|(\015)/", "\012", $text);

        // if the text is not valid UTF-8 we simply assume latin1
        // this won't break any worse than it breaks with the wrong encoding
        // but might actually fix the problem in many cases
        if (!Clean::isUtf8($text)) return Conversion::fromLatin1($text);

        return $text;
    }

    /**
     * Prepares text for print in Webforms by encoding special chars.
     * It also converts line endings to Windows format which is
     * pseudo standard for webforms.
     *
     * @param string $text
     * @return string
     * @see    cleanText() for 2unix conversion
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function forForm($text)
    {
        $text = str_replace("\012", "\015\012", $text ?? '');
        return htmlspecialchars($text);
    }

    /**
     * Removes quoting backslashes
     *
     * @param string $string
     * @param string $char backslashed character
     * @return string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function unslash($string, $char = "'")
    {
        return str_replace('\\' . $char, $char, $string);
    }

    /**
     * Wrapper around preg_quote adding the default delimiter
     *
     * @param string $string
     * @return string
     */
    public static function quotePattern($string)
    {
        return preg_quote($string, '/');
    }

    /**
     * Shorten a given string by removing data from the middle
     *
     * You can give the string in two parts, the first part $keep
     * will never be shortened. The second part $short will be cut
     * in the middle to shorten but only if at least $min chars are
     * left to display it. Otherwise it will be left off.
     *
     * @param string $keep the part to keep
     * @param string $short the part to shorten
     * @param int $max maximum chars you want for the whole string
     * @param int $min minimum number of chars to have left for middle shortening
     * @param string $char the shortening character to use
     * @return string
     */
    public static function shorten($keep, $short, $max, $min = 9, $char = '…')
    {
        $max -= PhpString::strlen($keep);
        if ($max < $min) return $keep;
        $len = PhpString::strlen($short);
        if ($len <= $max) return $keep . $short;
        $half = floor($max / 2);
        return $keep .
            PhpString::substr($short, 0, $half - 1) .
            $char .
            PhpString::substr($short, $len - $half);
    }
}
