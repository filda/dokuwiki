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
     * @todo    move to pageutils
     *
     * @param string $path
     * @param bool $keeptxt
     *
     * @return string
     */
    public static function fromPath($path, $keeptxt = false)
    {
        $id = utf8_decodeFN($path);
        $id = str_replace('/', ':', $id);
        if (!$keeptxt) $id = preg_replace('#\.txt$#', '', $id);
        $id = trim($id, ':');
        return $id;
    }
}
