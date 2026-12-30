<?php

/**
 * Utilities for handling pagenames
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 * @todo       Combine similar functions like {wiki,media,meta}FN()
 */

use dokuwiki\File\CacheFile;
use dokuwiki\File\Existence;
use dokuwiki\File\FileNameEncoder;
use dokuwiki\File\LocaleFile;
use dokuwiki\File\MediaPaths;
use dokuwiki\File\MediaResolver;
use dokuwiki\File\PagePaths;
use dokuwiki\File\PageResolver;
use dokuwiki\File\Resolver;
use dokuwiki\Id\HiddenPages;
use dokuwiki\Id\IdCleaner;
use dokuwiki\Id\IdParts;
use dokuwiki\Id\NearestPage;
use dokuwiki\Id\RequestId;
use dokuwiki\Id\SectionId;

/**
 * Fetch the an ID from request
 *
 * Uses either standard $_REQUEST variable or extracts it from
 * the full request URI when userewrite is set to 2
 *
 * For $param='id' $conf['start'] is returned if no id was found.
 * If the second parameter is true (default) the ID is cleaned.
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $param  the $_REQUEST variable name, default 'id'
 * @param bool   $clean  if true, ID is cleaned
 * @return string
 */
function getID($param = 'id', $clean = true)
{
    return RequestId::fromRequest()->get((string)$param, (bool)$clean);
}

/**
 * Remove unwanted chars from ID
 *
 * Cleans a given ID to only use allowed characters. Accented characters are
 * converted to unaccented ones
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param  string  $raw_id    The pageid to clean
 * @param  boolean $ascii     Force ASCII
 * @return string cleaned id
 */
function cleanID($raw_id, $ascii = false)
{
    global $cache_cleanid;

    $raw_id = (string)$raw_id;
    if ($ascii) {
        return IdCleaner::fromConfig()->clean($raw_id, true);
    }
    return $cache_cleanid[$raw_id] ??= IdCleaner::fromConfig()->clean($raw_id);
}

/**
 * Return namespacepart of a wiki ID
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $id
 * @return string|false the namespace part or false if the given ID has no namespace (root)
 */
function getNS($id)
{
    return IdParts::getNamespace((string)$id);
}

/**
 * Returns the ID without the namespace
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $id
 * @return string
 */
function noNS($id)
{
    return is_string($id) ? IdParts::getName($id) : $id;
}

/**
 * Returns the current namespace
 *
 * @author Nathan Fritz <fritzn@crown.edu>
 *
 * @param string $id
 * @return string
 */
function curNS($id)
{
    return IdParts::getCurrentNamespace((string)$id);
}

/**
 * Returns the ID without the namespace or current namespace for 'start' pages
 *
 * @author Nathan Fritz <fritzn@crown.edu>
 *
 * @param string $id
 * @return string
 */
function noNSorNS($id)
{
    global $conf;
    return IdParts::getNameOrNamespace((string)$id, (string)$conf['start']);
}

/**
 * Creates a XHTML valid linkid from a given headline title
 *
 * @param string  $title   The headline title
 * @param array|bool   $check   Existing IDs, not checked when it is no array
 * @return string the title
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function sectionID($title, &$check)
{
    return SectionId::fromTitle((string)$title, $check);
}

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
function page_exists($id, $rev = '', $clean = true, $date_at = false)
{
    return Existence::page((string)$id, $rev ?? '', (bool)$clean, (bool)$date_at);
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
function media_exists($id, $rev = '', $clean = true, $date_at = false)
{
    return Existence::media((string)$id, $rev ?? '', (bool)$clean, (bool)$date_at);
}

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
function wikiFN($raw_id, $rev = '', $clean = true)
{
    global $cache_wikifn;

    $id = str_replace(':', '/', $clean ? cleanID($raw_id) : (string)$raw_id);
    $rev = (int)$rev; // any falsy rev will be rev 0 in the cache
    return $cache_wikifn[$id][$rev] ??= PagePaths::fromConfig()->getPage($id, $rev);
}

/**
 * Returns the full path to the file for locking the page while editing.
 *
 * @author Ben Coburn <btcoburn@silicodon.net>
 *
 * @param string $id page id
 * @return string full path
 */
function wikiLockFN($id)
{
    return PagePaths::fromConfig()->getLock(cleanID($id));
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
function metaFN($id, $ext)
{
    return PagePaths::fromConfig()->getMeta(cleanID($id), (string)$ext);
}

/**
 * returns the full path to the media's meta file specified by ID and extension
 *
 * @author Kate Arzamastseva <pshns@ukr.net>
 *
 * @param string $id   media id
 * @param string $ext  extension of media
 * @return string
 */
function mediaMetaFN($id, $ext)
{
    return MediaPaths::fromConfig()->getMeta(cleanID($id), (string)$ext);
}

/**
 * returns an array of full paths to all metafiles of a given ID
 *
 * @author Esther Brunner <esther@kaffeehaus.ch>
 * @author Michael Hamann <michael@content-space.de>
 *
 * @param string $id page id
 * @return string[]
 */
function metaFiles($id)
{
    return PagePaths::fromConfig()->getMetaFiles(cleanID($id));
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
function mediaFN($id, $rev = '', $clean = true)
{
    return MediaPaths::fromConfig()->getMedia($clean ? cleanID($id) : (string)$id, empty($rev) ? null : (int)$rev);
}

/**
 * Returns the full filepath to a localized file if local
 * version isn't found the english one is returned
 *
 * @param  string $id  The id of the local file
 * @param  string $ext The file extension (usually txt)
 * @return string full filepath to localized file
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function localeFN($id, $ext = 'txt')
{
    return LocaleFile::fromConfig()->getPath((string)$id, (string)$ext);
}

/**
 * Resolve relative paths in IDs
 *
 * Do not call directly use resolve_mediaid or resolve_pageid
 * instead
 *
 * Partyly based on a cleanPath function found at
 * http://php.net/manual/en/function.realpath.php#57016
 *
 * @deprecated 2020-09-30
 * @param string $ns     namespace which is context of id
 * @param string $id     relative id
 * @param bool   $clean  flag indicating that id should be cleaned
 * @return string
 */
function resolve_id($ns, $id, $clean = true)
{
    global $conf;
    dbg_deprecated(Resolver::class . ' and its children');

    // some pre cleaning for useslash:
    if ($conf['useslash']) $id = str_replace('/', ':', $id);

    // if the id starts with a dot we need to handle the
    // relative stuff
    if ($id && $id[0] == '.') {
        // normalize initial dots without a colon
        $id = preg_replace('/^((\.+:)*)(\.+)(?=[^:\.])/', '\1\3:', $id);
        // prepend the current namespace
        $id = $ns . ':' . $id;

        // cleanup relatives
        $result = [];
        $pathA  = explode(':', $id);
        if (!$pathA[0]) $result[] = '';
        foreach ($pathA as $dir) {
            if ($dir == '..') {
                if (end($result) == '..') {
                    $result[] = '..';
                } elseif (!array_pop($result)) {
                    $result[] = '..';
                }
            } elseif ($dir && $dir != '.') {
                $result[] = $dir;
            }
        }
        if (!end($pathA)) $result[] = '';
        $id = implode(':', $result);
    } elseif ($ns !== false && !str_contains($id, ':')) {
        //if link contains no namespace. add current namespace (if any)
        $id = $ns . ':' . $id;
    }

    if ($clean) return cleanID($id);
    return $id;
}

/**
 * Returns a full media id
 *
 * @param string $ns namespace which is context of id
 * @param string &$media (reference) relative media id, updated to resolved id
 * @param bool &$exists (reference) updated with existance of media
 * @param int|string $rev
 * @param bool $date_at
 * @deprecated 2020-09-30
 */
function resolve_mediaid($ns, &$media, &$exists, $rev = '', $date_at = false)
{
    dbg_deprecated(MediaResolver::class);
    $resolver = new MediaResolver("$ns:deprecated");
    $media = $resolver->resolveId($media, $rev, $date_at);
    $exists = media_exists($media, $rev, false, $date_at);
}

/**
 * Returns a full page id
 *
 * @deprecated 2020-09-30
 * @param string $ns namespace which is context of id
 * @param string &$page (reference) relative page id, updated to resolved id
 * @param bool &$exists (reference) updated with existance of media
 * @param string $rev
 * @param bool $date_at
 */
function resolve_pageid($ns, &$page, &$exists, $rev = '', $date_at = false)
{
    dbg_deprecated(PageResolver::class);

    global $ID;
    if (getNS($ID) == $ns) {
        $context = $ID; // this is usually the case
    } else {
        $context = "$ns:deprecated"; // only used when a different context namespace was given
    }

    $resolver = new PageResolver($context);
    $page = $resolver->resolveId($page, $rev, $date_at);
    $exists = page_exists($page, $rev, false, $date_at);
}

/**
 * Returns the name of a cachefile from given data
 *
 * The needed directory is created by this function!
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $data  This data is used to create a unique md5 name
 * @param string $ext   This is appended to the filename if given
 * @return string       The filename of the cachefile
 */
function getCacheName($data, $ext = '')
{
    return CacheFile::fromConfig()->getPath((string)$data, (string)$ext);
}

/**
 * Checks a pageid against $conf['hidepages']
 *
 * @author Andreas Gohr <gohr@cosmocode.de>
 *
 * @param string $id page id
 * @return bool
 */
function isHiddenPage($id)
{
    return HiddenPages::fromConfig()->isHidden((string)$id);
}

/**
 * callback checks if page is hidden
 *
 * @param array{id: string, hidden: bool} $data event data - see isHiddenPage()
 * @return void
 */
function _isHiddenPage(&$data)
{
    HiddenPages::fromConfig()->check($data);
}

/**
 * Reverse of isHiddenPage
 *
 * @author Andreas Gohr <gohr@cosmocode.de>
 *
 * @param string $id page id
 * @return bool
 */
function isVisiblePage($id)
{
    return !isHiddenPage($id);
}

/**
 * Format an id for output to a user
 *
 * Namespaces are denoted by a trailing “:*”. The root namespace is
 * “*”. Output is escaped.
 *
 * @author Adrian Lang <lang@cosmocode.de>
 *
 * @param string $id page id
 * @return string
 */
function prettyprint_id($id)
{
    return IdParts::format((string)$id);
}

/**
 * Encode a UTF-8 filename to use on any filesystem
 *
 * Uses the 'fnencode' option to determine encoding
 *
 * When the second parameter is true the string will
 * be encoded only if non ASCII characters are detected -
 * This makes it safe to run it multiple times on the
 * same string (default is true)
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @see    urlencode
 *
 * @param string $file file name
 * @param bool   $safe if true, only encoded when non ASCII characters detected
 * @return string
 */
function utf8_encodeFN($file, $safe = true)
{
    return FileNameEncoder::fromConfig()->encode((string)$file, (bool)$safe);
}

/**
 * Decode a filename back to UTF-8
 *
 * Uses the 'fnencode' option to determine encoding
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @see    urldecode
 *
 * @param string $file file name
 * @return string
 */
function utf8_decodeFN($file)
{
    return FileNameEncoder::fromConfig()->decode((string)$file);
}

/**
 * Find a page in the current namespace (determined from $ID) or any
 * higher namespace that can be accessed by the current user,
 * this condition can be overriden by an optional parameter.
 *
 * Used for sidebars, but can be used other stuff as well
 *
 * @todo   add event hook
 *
 * @param  string $page the pagename you're looking for
 * @param bool $useacl only return pages readable by the current user, false to ignore ACLs
 * @return false|string the full page id of the found page, false if any
 */
function page_findnearest($page, $useacl = true)
{
    global $ID;
    return (new NearestPage((string)$ID, $useacl ? auth_quickaclcheck(...) : null))->find((string)$page);
}
