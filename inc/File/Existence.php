<?php

namespace dokuwiki\File;

use dokuwiki\ChangeLog\ChangeLog;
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
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @param string $id page id, an anchor is ignored
     * @param string|int $rev empty or revision timestamp
     * @param bool $clean flag indicating that $id should be cleaned (see wikiFN as well)
     * @param bool $dateAt $rev is a date, check the revision that was the current one then
     */
    public static function page(string $id, string|int $rev = '', bool $clean = true, bool $dateAt = false): bool
    {
        $id = explode('#', $id, 2)[0]; // #3608
        if ($rev !== '' && $dateAt) {
            $rev = self::getRevisionAt(new PageChangeLog($id), $rev);
        }
        return file_exists(wikiFN($id, $rev, $clean));
    }

    /**
     * Media existence check
     *
     * @param string $id media id
     * @param string|int $rev empty or revision timestamp
     * @param bool $clean flag indicating that $id should be cleaned (see mediaFN as well)
     * @param bool $dateAt $rev is a date, check the revision that was the current one then
     */
    public static function media(string $id, string|int $rev = '', bool $clean = true, bool $dateAt = false): bool
    {
        if ($rev !== '' && $dateAt) {
            $rev = self::getRevisionAt(new MediaChangeLog($id), $rev);
        }
        return file_exists(mediaFN($id, $rev, $clean));
    }

    protected static function getRevisionAt(ChangeLog $changeLog, string|int $date): string|int
    {
        $revision = $changeLog->getLastRevisionAt((int)$date);
        return $revision === false ? $date : $revision;
    }
}
