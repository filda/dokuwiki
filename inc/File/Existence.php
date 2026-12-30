<?php

namespace dokuwiki\File;

use dokuwiki\ChangeLog\MediaChangeLog;
use dokuwiki\ChangeLog\PageChangeLog;

/**
 * Checks if pages and media files exist
 */
class Existence
{
    /**
     * Wiki page existence check
     *
     * parameters as for wikiFN
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @param string $id page id
     * @param string|int $rev empty or revision timestamp
     * @param bool $clean flag indicating that $id should be cleaned (see wikiFN as well)
     * @param bool $date_at
     * @return bool exists?
     */
    public static function page($id, $rev = '', $clean = true, $date_at = false)
    {
        $id = (explode('#', $id, 2))[0]; // #3608

        if ($rev !== '' && $date_at) {
            $pagelog = new PageChangeLog($id);
            $pagelog_rev = $pagelog->getLastRevisionAt($rev);
            if ($pagelog_rev !== false)
                $rev = $pagelog_rev;
        }
        return file_exists(PagePaths::getPage($id, $rev, $clean));
    }

    /**
     * Media existence check
     *
     * @param string $id page id
     * @param string|int $rev empty or revision timestamp
     * @param bool $clean flag indicating that $id should be cleaned (see mediaFN as well)
     * @param bool $date_at
     * @return bool exists?
     */
    public static function media($id, $rev = '', $clean = true, $date_at = false)
    {
        if ($rev !== '' && $date_at) {
            $changeLog = new MediaChangeLog($id);
            $changelog_rev = $changeLog->getLastRevisionAt($rev);
            if ($changelog_rev !== false) {
                $rev = $changelog_rev;
            }
        }
        return file_exists(MediaPaths::getMedia($id, $rev, $clean));
    }
}
