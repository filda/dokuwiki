<?php

namespace dokuwiki\Id;

use dokuwiki\Utf8\Clean;
use dokuwiki\Utf8\PhpString;

/**
 * Removes unwanted characters from IDs
 */
class IdCleaner
{
    /**
     * Remove unwanted chars from ID
     *
     * Cleans a given ID to only use allowed characters. Accented characters are
     * converted to unaccented ones
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param  string  $raw_id    The pageid to clean
     * @param  boolean $ascii     Force ASCII
     * @return string cleaned id
     */
    public static function clean($raw_id, $ascii = false)
    {
        global $conf;
        static $sepcharpat = null;

        global $cache_cleanid;
        $cache = & $cache_cleanid;

        // check if it's already in the memory cache
        if (!$ascii && isset($cache[(string)$raw_id])) {
            return $cache[(string)$raw_id];
        }

        $sepchar = $conf['sepchar'];
        if ($sepcharpat == null) // build string only once to save clock cycles
            $sepcharpat = '#\\' . $sepchar . '+#';

        $id = trim((string)$raw_id);
        $id = PhpString::strtolower($id);

        //alternative namespace seperator
        if ($conf['useslash']) {
            $id = strtr($id, ';/', '::');
        } else {
            $id = strtr($id, ';/', ':' . $sepchar);
        }

        if ($conf['deaccent'] == 2 || $ascii) $id = Clean::romanize($id);
        if ($conf['deaccent'] || $ascii) $id = Clean::deaccent($id, -1);

        //remove specials
        $id = Clean::stripspecials($id, $sepchar, '\*');

        if ($ascii) $id = Clean::strip($id);

        //clean up
        $id = preg_replace($sepcharpat, $sepchar, $id);
        $id = preg_replace('#:+#', ':', $id);
        $id = trim($id, ':._-');
        $id = preg_replace('#:[:\._\-]+#', ':', $id);
        $id = preg_replace('#[:\._\-]+:#', ':', $id);

        if (!$ascii) $cache[(string)$raw_id] = $id;
        return($id);
    }
}
