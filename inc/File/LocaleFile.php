<?php

namespace dokuwiki\File;

/**
 * The localized texts
 */
class LocaleFile
{
    /**
     * Returns the full filepath to a localized file if local
     * version isn't found the english one is returned
     *
     * @param  string $id  The id of the local file
     * @param  string $ext The file extension (usually txt)
     * @return string full filepath to localized file
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getPath($id, $ext = 'txt')
    {
        global $conf;
        $file = DOKU_CONF . 'lang/' . $conf['lang'] . '/' . $id . '.' . $ext;
        if (!file_exists($file)) {
            $file = DOKU_INC . 'inc/lang/' . $conf['lang'] . '/' . $id . '.' . $ext;
            if (!file_exists($file)) {
                //fall back to english
                $file = DOKU_INC . 'inc/lang/en/' . $id . '.' . $ext;
            }
        }
        return $file;
    }
}
