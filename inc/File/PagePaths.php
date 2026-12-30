<?php

namespace dokuwiki\File;

use dokuwiki\Id\IdCleaner;

/**
 * The files of a page
 */
class PagePaths
{
    /**
     * returns the full path to the datafile specified by ID and optional revision
     *
     * The filename is URL encoded to protect Unicode chars
     *
     * @param  $raw_id  string   id of wikipage
     * @param  $rev     int|string   page revision, empty string for current
     * @param  $clean   bool     flag indicating that $raw_id should be cleaned.  Only set to false
     *                           when $id is guaranteed to have been cleaned already.
     * @return string full path
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getPage($raw_id, $rev = '', $clean = true)
    {
        global $conf;

        global $cache_wikifn;
        $cache = & $cache_wikifn;

        $id = $raw_id;
        $rev = (int) $rev; // any falsy rev will be rev 0 in the cache

        if ($clean) $id = IdCleaner::clean($id);
        $id = str_replace(':', '/', $id);

        if (isset($cache[$id]) && isset($cache[$id][$rev])) {
            return $cache[$id][$rev];
        }

        if (empty($rev)) {
            $fn = $conf['datadir'] . '/' . FileNameEncoder::encode($id) . '.txt';
        } else {
            $fn = $conf['olddir'] . '/' . FileNameEncoder::encode($id) . '.' . $rev . '.txt';
            if ($conf['compression']) {
                //test for extensions here, we want to read both compressions
                if (file_exists($fn . '.gz')) {
                    $fn .= '.gz';
                } elseif (file_exists($fn . '.bz2')) {
                    $fn .= '.bz2';
                } else {
                    //file doesnt exist yet, so we take the configured extension
                    $fn .= '.' . $conf['compression'];
                }
            }
        }

        if (!isset($cache[$id])) {
            $cache[$id] = [];
        }
        $cache[$id][$rev] = $fn;
        return $fn;
    }

    /**
     * Returns the full path to the file for locking the page while editing.
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     *
     * @param string $id page id
     * @return string full path
     */
    public static function getLock($id)
    {
        global $conf;
        return $conf['lockdir'] . '/' . md5(IdCleaner::clean($id)) . '.lock';
    }

    /**
     * returns the full path to the meta file specified by ID and extension
     *
     * @author Steven Danz <steven-danz@kc.rr.com>
     *
     * @param string $id   page id
     * @param string $ext  file extension
     * @return string full path
     */
    public static function getMeta($id, $ext)
    {
        global $conf;
        $id = IdCleaner::clean($id);
        $id = str_replace(':', '/', $id);

        $fn = $conf['metadir'] . '/' . FileNameEncoder::encode($id) . $ext;
        return $fn;
    }

    /**
     * returns an array of full paths to all metafiles of a given ID
     *
     * @author Esther Brunner <esther@kaffeehaus.ch>
     * @author Michael Hamann <michael@content-space.de>
     *
     * @param string $id page id
     * @return array
     */
    public static function getMetaFiles($id)
    {
        $basename = self::getMeta($id, '');
        $files    = glob($basename . '.*', GLOB_MARK);
        // filter files like foo.bar.meta when $id == 'foo'
        return    $files ? preg_grep('/^' . preg_quote($basename, '/') . '\.[^.\/]*$/u', $files) : [];
    }
}
