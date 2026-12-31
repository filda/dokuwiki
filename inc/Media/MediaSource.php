<?php

namespace dokuwiki\Media;

/**
 * Where a media file comes from and who can read it
 */
class MediaSource
{
    /**
     * check if a media is external source
     *
     * @author Gerrit Uitslag <klapinklapin@gmail.com>
     *
     * @param string $id the media ID or URL
     * @return bool
     */
    public static function isExternal($id)
    {
        if (preg_match('#^(?:https?|ftp)://#i', $id)) return true;
        return false;
    }

    /**
     * Check if a media item is public (eg, external URL or readable by @ALL)
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $id  the media ID or URL
     * @return bool
     */
    public static function isPublic($id)
    {
        if (self::isExternal($id)) return true;
        $id = cleanID($id);
        if (auth_aclcheck(mediaAclPath($id), '', []) >= AUTH_READ) return true;
        return false;
    }
}
