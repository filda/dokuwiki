<?php

namespace dokuwiki\Ui\Media;

use dokuwiki\File\MediaFile;
use dokuwiki\Ui\MediaDiff;
use dokuwiki\Ui\MediaRevisions;

/**
 * Tabs of the media manager with a single file
 */
class DetailTabs
{
    /**
     * Prints tab that displays mediafile details
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string     $image media id
     * @param string     $ns
     * @param null|int   $auth  permission level
     * @param string|int $rev   revision timestamp or empty string
     */
    public static function showView($image, $ns, $auth = null, $rev = '')
    {
        global $lang;
        if (is_null($auth)) $auth = auth_quickaclcheck("$ns:*");

        if ($image && $auth >= AUTH_READ) {
            $mf = new MediaFile($image, $rev);
            echo (new Display($mf))->getDetailHtml();
            ManagerForms::showPreviewButtons($image, $auth, $rev);
            FileDetails::show($image, $auth, $rev, $mf->getMeta());
        } else {
            echo '<div class="nothing">' . $lang['media_perm_read'] . '</div>' . NL;
        }
    }

    /**
     * Prints tab that displays form for editing mediafile metadata
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string     $image media id
     * @param string     $ns
     * @param null|int   $auth permission level
     */
    public static function showEdit($image, $ns, $auth = null)
    {
        if (is_null($auth)) $auth = auth_quickaclcheck("$ns:*");

        if ($image) {
            [, $mime] = mimetype($image);
            if ($mime == 'image/jpeg') ManagerForms::showMeta($image, $auth);
        }
    }

    /**
     * Prints tab that displays mediafile revisions
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string     $image media id
     * @param string     $ns
     * @param null|int   $auth permission level
     */
    public static function showHistory($image, $ns, $auth = null)
    {
        global $lang;
        global $INPUT;

        if (is_null($auth)) $auth = auth_quickaclcheck("$ns:*");
        $do = $INPUT->str('mediado');

        if ($auth >= AUTH_READ && $image) {
            if ($do == 'diff') {
                (new MediaDiff($image))->show();
            } else {
                $first = $INPUT->int('first', -1);
                (new MediaRevisions($image))->show($first);
            }
        } else {
            echo '<div class="nothing">' . $lang['media_perm_read'] . '</div>' . NL;
        }
    }
}
