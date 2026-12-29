<?php

namespace dokuwiki\Js;

use dokuwiki\Extension\Event;

/**
 * Where the browser loads jQuery from
 */
class JQueryUrls
{
    /**
     * Returns the jquery script URLs for the versions defined in lib/scripts/jquery/versions
     *
     * @trigger CONFUTIL_CDN_SELECT
     * @return array
     */
    public static function getUrls()
    {
        // load version info
        $versions = [];
        $lines = file(DOKU_INC . 'lib/scripts/jquery/versions');
        foreach ($lines as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if ($line === '') continue;
            [$key, $val] = sexplode('=', $line, 2, '');
            $key = trim($key);
            $val = trim($val);
            $versions[$key] = $val;
        }

        $src = [];
        $data = ['versions' => $versions, 'src' => &$src];
        $event = new Event('CONFUTIL_CDN_SELECT', $data);
        if ($event->advise_before()) {
            $jqmod = md5(implode('-', $versions));
            $src[] = DOKU_BASE . 'lib/exe/jquery.php' . '?tseed=' . $jqmod;
        }
        $event->advise_after();

        return $src;
    }
}
