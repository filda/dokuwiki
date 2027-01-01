<?php

namespace dokuwiki\Info;

use dokuwiki\Session;

/**
 * Trace of the recently visited pages
 */
class Breadcrumbs
{
    /**
     * This builds the breadcrumb trail and returns it as array
     *
     * @return string[] with the data: array(pageid=>name, ... )
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function get()
    {
        // we prepare the breadcrumbs early for quick session closing
        static $crumbs = null;
        if ($crumbs != null) return $crumbs;

        global $ID;
        global $ACT;
        global $conf;
        global $INFO;

        //first visit?
        $crumbs = Session::getInstance()->get('bc', []);
        //we only save on show and existing visible readable wiki documents
        $file = wikiFN($ID);
        if ($ACT != 'show' || $INFO['perm'] < AUTH_READ || isHiddenPage($ID) || !file_exists($file)) {
            return $crumbs;
        }

        // page names
        $name = noNSorNS($ID);
        if (useHeading('navigation')) {
            // get page title
            $title = p_get_first_heading($ID, METADATA_RENDER_USING_SIMPLE_CACHE);
            if ($title) {
                $name = $title;
            }
        }

        //remove ID from array
        if (isset($crumbs[$ID])) {
            unset($crumbs[$ID]);
        }

        //add to array
        $crumbs[$ID] = $name;
        //reduce size
        while (count($crumbs) > $conf['breadcrumbs']) {
            array_shift($crumbs);
        }
        //save to session
        Session::getInstance()->set('bc', $crumbs);
        return $crumbs;
    }
}
