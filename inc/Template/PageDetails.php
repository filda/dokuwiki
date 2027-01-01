<?php

namespace dokuwiki\Template;

use dokuwiki\Input\Input;

/**
 * User, file and last change of the page
 */
class PageDetails
{
    /**
     * Print info if the user is logged in
     * and show full name in that case
     *
     * Could be enhanced with a profile link in future?
     *
     * @return bool
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function showUser()
    {
        global $lang;
        /** @var Input $INPUT */
        global $INPUT;

        if ($INPUT->server->str('REMOTE_USER')) {
            echo $lang['loggedinas'] . ' ' . userlink();
            return true;
        }
        return false;
    }

    /**
     * Print some info about the current page
     *
     * @param bool $ret return content instead of printing it
     * @return bool|string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function show($ret = false)
    {
        global $conf;
        global $lang;
        global $INFO;
        global $ID;

        // return if we are not allowed to view the page
        if (!auth_quickaclcheck($ID)) {
            return false;
        }

        // prepare date and path
        $fn = $INFO['filepath'];
        if (!$conf['fullpath']) {
            if ($INFO['rev']) {
                $fn = str_replace($conf['olddir'] . '/', '', $fn);
            } else {
                $fn = str_replace($conf['datadir'] . '/', '', $fn);
            }
        }
        $fn = utf8_decodeFN($fn);
        $dateLocal = dformat($INFO['lastmod']);
        $dateIso = date(DATE_ISO8601, $INFO['lastmod']);

        // print it
        if ($INFO['exists']) {
            $out = '<bdi>' . $fn . '</bdi>';
            $out .= ' · ';
            $out .= $lang['lastmod'];
            $out .= ' ';
            $out .= '<time datetime="' . $dateIso . '">' . $dateLocal . '</time>';
            if ($INFO['editor']) {
                $out .= ' ' . $lang['by'] . ' ';
                $out .= '<bdi>' . editorinfo($INFO['editor']) . '</bdi>';
            } else {
                $out .= ' (' . $lang['external_edit'] . ')';
            }
            if ($INFO['locked']) {
                $out .= ' · ';
                $out .= $lang['lockedby'];
                $out .= ' ';
                $out .= '<bdi>' . editorinfo($INFO['locked']) . '</bdi>';
            }
            if ($ret) {
                return $out;
            }
            echo $out;
            return true;
        }
        return false;
    }

    /**
     * This function inserts a small gif which in reality is the indexer function.
     *
     * Should be called somewhere at the very end of the main.php template
     *
     * @return bool
     */
    public static function showTaskRunner()
    {
        global $ID;

        $p = [];
        $p['src'] = DOKU_BASE . 'lib/exe/taskrunner.php?id=' . rawurlencode($ID) .
            '&' . time();
        $p['width'] = 2; //no more 1x1 px image because we live in times of ad blockers...
        $p['height'] = 1;
        $p['alt'] = '';
        $att = buildAttributes($p);
        echo "<img $att />";
        return true;
    }
}
