<?php

namespace dokuwiki\Id;

use dokuwiki\File\Existence;

/**
 * Finds a page in the current or a higher namespace
 */
class NearestPage
{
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
    public static function find($page, $useacl = true)
    {
        if ((string) $page === '') return false;
        global $ID;

        $ns = $ID;
        do {
            $ns = IdParts::getNamespace($ns);
            $pageid = IdCleaner::clean("$ns:$page");
            if (Existence::page($pageid) && (!$useacl || auth_quickaclcheck($pageid) >= AUTH_READ)) {
                return $pageid;
            }
        } while ($ns !== false);

        return false;
    }
}
