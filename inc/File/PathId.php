<?php

namespace dokuwiki\File;

/**
 * Converts paths to IDs
 */
class PathId
{
    /**
     * translates a document path to an ID
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $path path below the data directory
     * @param bool $keepTxt keep the extension .txt
     */
    public static function fromPath(string $path, bool $keepTxt = false): string
    {
        $id = str_replace('/', ':', utf8_decodeFN($path));
        if (!$keepTxt) {
            $id = (string)preg_replace('#\.txt$#', '', $id);
        }
        return trim($id, ':');
    }
}
