<?php

namespace dokuwiki\Info;

/**
 * State of the current media file for the global $INFO
 */
class MediaInfo
{
    /**
     * Return information about the current media item as an associative array.
     *
     * @return array with info about current media item
     */
    public static function get()
    {
        global $NS;
        global $IMG;

        $info = UserInfo::get("$NS:*");
        $info['image'] = $IMG;

        return $info;
    }
}
