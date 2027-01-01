<?php

namespace dokuwiki\Edit;

use dokuwiki\Cache\CacheRenderer;
use dokuwiki\File\PageFile;
use dokuwiki\Search\MetadataSearch;

/**
 * Saves pages and tells the others about it
 */
class PageSaver
{
    /**
     * Saves a wikitext by calling io_writeWikiPage.
     * Also directs changelog and attic updates.
     *
     * @param string $id page id
     * @param string $text wikitext being saved
     * @param string $summary summary of text update
     * @param bool $minor mark this saved version as minor update
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Ben Coburn <btcoburn@silicodon.net>
     *
     */
    public static function save($id, $text, $summary, $minor = false)
    {

        // get COMMON_WIKIPAGE_SAVE event data
        $data = (new PageFile($id))->saveWikiText($text, $summary, $minor);
        if (!$data) return; // save was cancelled (for no changes or by a plugin)

        // send notify mails
        ['oldRevision' => $rev, 'newRevision' => $new_rev, 'summary' => $summary] = $data;
        PageNotification::fromRequest()->send($id, 'admin', $rev, $summary, $minor, $new_rev);
        PageNotification::fromRequest()->send($id, 'subscribers', $rev, $summary, $minor, $new_rev);

        // if useheading is enabled, purge the cache of all linking pages
        if (useHeading('content')) {
            $pages = (new MetadataSearch())->backlinks($id, true);
            foreach ($pages as $page) {
                $cache = new CacheRenderer($page, wikiFN($page), 'xhtml');
                $cache->removeCache();
            }
        }
    }
}
