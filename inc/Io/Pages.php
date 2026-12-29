<?php

namespace dokuwiki\Io;

use dokuwiki\Extension\Event;

/**
 * Files of the wiki pages, plugins can change what is read and written
 */
class Pages
{
    /**
     * Used to read in a DokuWiki page from file, and send IO_WIKIPAGE_READ events.
     *
     * Generates the action event which delegates to io_readFile().
     * Action plugins are allowed to modify the page content in transit.
     * The file path should not be changed.
     *
     * Event data:
     * $data[0]    The raw arguments for io_readFile as an array.
     * $data[1]    ns: The colon separated namespace path minus the trailing page name. (false if root ns)
     * $data[2]    page_name: The wiki page name.
     * $data[3]    rev: The page revision, false for current wiki pages.
     *
     * @param string $file filename
     * @param string $id page id
     * @param bool|int|string $rev revision timestamp
     * @return string
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public static function read($file, $id, $rev = false)
    {
        if (empty($rev)) {
            $rev = false;
        }
        $data = [[$file, true], getNS($id), noNS($id), $rev];
        return Event::createAndTrigger('IO_WIKIPAGE_READ', $data, [self::class, 'readAction'], false);
    }

    /**
     * Callback adapter for io_readFile().
     *
     * @param array $data event data
     * @return string
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public static function readAction($data)
    {
        if (is_array($data) && is_array($data[0]) && count($data[0]) === 2) {
            return Reader::read(...$data[0]);
        }
        return ''; //callback error
    }

    /**
     * Used to write out a DokuWiki page to file, and send IO_WIKIPAGE_WRITE events.
     *
     * This generates an action event and delegates to io_saveFile().
     * Action plugins are allowed to modify the page content in transit.
     * The file path should not be changed.
     * (The append parameter is set to false.)
     *
     * Event data:
     * $data[0]    The raw arguments for io_saveFile as an array.
     * $data[1]    ns: The colon separated namespace path minus the trailing page name. (false if root ns)
     * $data[2]    page_name: The wiki page name.
     * $data[3]    rev: The page revision, false for current wiki pages.
     *
     * @param string $file filename
     * @param string $content
     * @param string $id page id
     * @param int|bool|string $rev timestamp of revision
     * @return bool
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public static function write($file, $content, $id, $rev = false)
    {
        if (empty($rev)) {
            $rev = false;
        }
        if ($rev === false) {
            Namespaces::create($id); // create namespaces as needed
        }
        $data = [[$file, $content, false], getNS($id), noNS($id), $rev];
        return Event::createAndTrigger('IO_WIKIPAGE_WRITE', $data, [self::class, 'writeAction'], false);
    }

    /**
     * Callback adapter for io_saveFile().
     *
     * @param array $data event data
     * @return bool
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public static function writeAction($data)
    {
        if (is_array($data) && is_array($data[0]) && count($data[0]) === 3) {
            $ok = Writer::save(...$data[0]);
            // for attic files make sure the file has the mtime of the revision
            if ($ok && is_int($data[3]) && $data[3] > 0) {
                @touch($data[0][0], $data[3]);
            }
            return $ok;
        }
        return false; //callback error
    }
}
