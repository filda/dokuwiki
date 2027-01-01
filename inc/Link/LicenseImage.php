<?php

namespace dokuwiki\Link;

/**
 * Image of the license of the wiki
 */
class LicenseImage
{
    /**
     * Returns the path to a image file for the currently chosen license.
     * When no image exists, returns an empty string
     *
     * @param string $type - type of image 'badge' or 'button'
     * @return string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function getPath($type)
    {
        global $license;
        global $conf;
        if (!$conf['license']) return '';
        if (!is_array($license[$conf['license']])) return '';
        $try = [];
        $try[] = 'lib/images/license/' . $type . '/' . $conf['license'] . '.png';
        $try[] = 'lib/images/license/' . $type . '/' . $conf['license'] . '.gif';
        if (str_starts_with($conf['license'], 'cc-')) {
            $try[] = 'lib/images/license/' . $type . '/cc.png';
        }
        foreach ($try as $src) {
            if (file_exists(DOKU_INC . $src)) return $src;
        }
        return '';
    }
}
