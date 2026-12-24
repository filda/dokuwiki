<?php

/**
 * Sitemap handling functions
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Michael Hamann <michael@content-space.de>
 */

namespace dokuwiki\plugin\xmlsitemap;

use dokuwiki\Extension\Event;
use dokuwiki\Logger;
use dokuwiki\Search\Indexer;

/**
 * A class for building sitemaps
 *
 * @author Michael Hamann
 */
class Mapper
{
    /**
     * Builds a Google Sitemap of all public pages known to the indexer
     *
     * The map is placed in the cache directory named sitemap.xml.gz - This
     * file needs to be writable!
     *
     * @author Michael Hamann
     * @author Andreas Gohr
     * @link   https://www.google.com/webmasters/sitemaps/docs/en/about.html
     * @link   http://www.sitemaps.org/
     *
     * @return bool
     */
    public static function generate()
    {
        global $conf;
        if ($conf['sitemap'] < 1 || !is_numeric($conf['sitemap'])) return false;

        $sitemap = Mapper::getFilePath();

        if (file_exists($sitemap)) {
            if (!is_writable($sitemap)) {
                return false;
            }
            if (filesize($sitemap) && filemtime($sitemap) > time() - $conf['sitemap'] * 86400) {
                Logger::debug('Sitemapper::generate(): Sitemap up to date');
                return false;
            }
        } elseif (!is_writable(dirname($sitemap))) {
            return false;
        }

        Logger::debug("Sitemapper::generate(): using $sitemap");

        $pages = (new Indexer())->getAllPages();
        Logger::debug('Sitemapper::generate(): creating sitemap using ' . count($pages) . ' pages');
        $items = [];

        // build the sitemap items
        foreach ($pages as $id) {
            //skip hidden, non existing and restricted files
            if (isHiddenPage($id)) continue;
            if (auth_aclcheck($id, '', []) < AUTH_READ) continue;
            $item = Item::createFromID($id);
            if ($item instanceof Item)
                $items[] = $item;
        }

        // event handlers may create items under the name used by DokuWiki
        if (!class_exists('dokuwiki\\Sitemap\\Item', false)) {
            class_alias(Item::class, 'dokuwiki\\Sitemap\\Item');
        }

        $eventData = ['items' => &$items, 'sitemap' => &$sitemap];
        $event = new Event('SITEMAP_GENERATE', $eventData);
        if ($event->advise_before(true)) {
            /** @var Item[] $items */
            /** @var string $sitemap */
            $event->result = io_saveFile($sitemap, (new Mapper())->getXML($items));
        }
        $event->advise_after();

        return (bool)$event->result;
    }

    /**
     * Builds the sitemap XML string from the given array auf SitemapItems.
     *
     * @param Item[] $items The SitemapItems that shall be included in the sitemap.
     * @return string The sitemap XML.
     *
     * @author Michael Hamann
     */
    private function getXML($items)
    {
        ob_start();
        echo '<?xml version="1.0" encoding="UTF-8"?>' . NL;
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . NL;
        foreach ($items as $item) {
            echo $item->toXML();
        }
        echo '</urlset>' . NL;
        return (string)ob_get_clean();
    }

    /**
     * Helper function for getting the path to the sitemap file.
     *
     * @return string The path to the sitemap file.
     *
     * @author Michael Hamann
     */
    public static function getFilePath()
    {
        global $conf;

        $sitemap = $conf['cachedir'] . '/sitemap.xml';
        if (self::sitemapIsCompressed()) {
            $sitemap .= '.gz';
        }

        return $sitemap;
    }

    /**
     * Helper function for checking if the sitemap is compressed
     *
     * @return bool If the sitemap file is compressed
     */
    public static function sitemapIsCompressed()
    {
        global $conf;
        return $conf['compression'] === 'bz2' || $conf['compression'] === 'gz';
    }
}
