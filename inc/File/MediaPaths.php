<?php

namespace dokuwiki\File;

use dokuwiki\Id\IdCleaner;

/**
 * The files of a media file
 */
class MediaPaths
{
    /**
     * returns the full path to the media's meta file specified by ID and extension
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $id   media id
     * @param string $ext  extension of media
     * @return string
     */
    public static function getMeta($id, $ext)
    {
        global $conf;
        $id = IdCleaner::clean($id);
        $id = str_replace(':', '/', $id);

        $fn = $conf['mediametadir'] . '/' . FileNameEncoder::encode($id) . $ext;
        return $fn;
    }

    /**
     * returns the full path to the mediafile specified by ID
     *
     * The filename is URL encoded to protect Unicode chars
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string     $id  media id
     * @param string|int $rev empty string or revision timestamp
     * @param bool $clean
     *
     * @return string full path
     */
    public static function getMedia($id, $rev = '', $clean = true)
    {
        global $conf;
        if ($clean) $id = IdCleaner::clean($id);
        $id = str_replace(':', '/', $id);
        if (empty($rev)) {
            return $conf['mediadir'] . '/' . FileNameEncoder::encode($id);
        }
        $ext = mimetype($id);
        $name = substr($id, 0, -1 * strlen($ext[0]) - 1);
        return $conf['mediaolddir'] . '/' . FileNameEncoder::encode($name . '.' . ( (int) $rev ) . '.' . $ext[0]);
    }
}
