<?php

namespace dokuwiki\Text;

use function PHP81_BC\strftime;

/**
 * Dates as people read them
 */
class DateFormat
{
    public function __construct(private readonly string $defaultFormat)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self($conf['dformat']);
    }

    /**
     * Return the given timestamp as human readable, fuzzy age
     *
     * @param int $dt timestamp
     * @return string
     * @author Andreas Gohr <gohr@cosmocode.de>
     *
     */
    public static function getAge($dt)
    {
        global $lang;

        $ago = time() - $dt;
        if ($ago > 24 * 60 * 60 * 30 * 12 * 2) {
            return sprintf($lang['years'], round($ago / (24 * 60 * 60 * 30 * 12)));
        }
        if ($ago > 24 * 60 * 60 * 30 * 2) {
            return sprintf($lang['months'], round($ago / (24 * 60 * 60 * 30)));
        }
        if ($ago > 24 * 60 * 60 * 7 * 2) {
            return sprintf($lang['weeks'], round($ago / (24 * 60 * 60 * 7)));
        }
        if ($ago > 24 * 60 * 60 * 2) {
            return sprintf($lang['days'], round($ago / (24 * 60 * 60)));
        }
        if ($ago > 60 * 60 * 2) {
            return sprintf($lang['hours'], round($ago / (60 * 60)));
        }
        if ($ago > 60 * 2) {
            return sprintf($lang['minutes'], round($ago / (60)));
        }
        return sprintf($lang['seconds'], $ago);
    }

    /**
     * Wraps around strftime but provides support for fuzzy dates
     *
     * The format default to $conf['dformat']. It is passed to
     * strftime - %f can be used to get the value from datetime_h()
     *
     * @param int|null $dt timestamp when given, null will take current timestamp
     * @param string $format empty default to $conf['dformat'], or provide format as recognized by strftime()
     * @return string
     * @author Andreas Gohr <gohr@cosmocode.de>
     *
     * @see datetime_h
     */
    public function format($dt = null, $format = '')
    {
        if (is_null($dt)) $dt = time();
        $dt = (int)$dt;
        if (!$format) $format = $this->defaultFormat;

        $format = str_replace('%f', self::getAge($dt), $format);
        return strftime($format, $dt);
    }

    /**
     * Formats a timestamp as ISO 8601 date
     *
     * @param int $int_date current date in UNIX timestamp
     * @return string
     * @author <ungu at terong dot com>
     * @link http://php.net/manual/en/function.date.php#54072
     *
     */
    public static function toIso8601($int_date)
    {
        $date_mod = date('Y-m-d\TH:i:s', $int_date);
        $pre_timezone = date('O', $int_date);
        $time_zone = substr($pre_timezone, 0, 3) . ":" . substr($pre_timezone, 3, 2);
        $date_mod .= $time_zone;
        return $date_mod;
    }
}
