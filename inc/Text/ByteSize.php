<?php

namespace dokuwiki\Text;

/**
 * Sizes in bytes as people write them
 */
class ByteSize
{
    /**
     * Return the human readable size of a file
     *
     * @param int $size A file size
     * @param int $dec A number of decimal places
     * @return string human readable size
     *
     * @author      Martin Benjamin <b.martin@cybernet.ch>
     * @author      Aidan Lister <aidan@php.net>
     * @version     1.0.0
     */
    public static function format($size, $dec = 1)
    {
        $sizes = ['B', 'KB', 'MB', 'GB'];
        $count = count($sizes);
        $i = 0;

        while ($size >= 1024 && ($i < $count - 1)) {
            $size /= 1024;
            $i++;
        }

        return round($size, $dec) . "\xC2\xA0" . $sizes[$i]; //non-breaking space
    }

    /**
     * Convert php.ini shorthands to byte
     *
     * On 32 bit systems values >= 2GB will fail!
     *
     * -1 (infinite size) will be reported as -1
     *
     * @link   https://www.php.net/manual/en/faq.using.php#faq.using.shorthandbytes
     * @param string $value PHP size shorthand
     * @return int
     */
    public static function parse($value)
    {
        $ret = match (strtoupper(substr($value, -1))) {
            'G' => (int)substr($value, 0, -1) * 1024 * 1024 * 1024,
            'M' => (int)substr($value, 0, -1) * 1024 * 1024,
            'K' => (int)substr($value, 0, -1) * 1024,
            default => (int)$value,
        };
        return $ret;
    }
}
