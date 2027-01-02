<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;

/**
 * Content of the media manager in the popup window
 */
class MediaPopup
{
    /**
     * prints the "main content" in the mediamanager popup
     *
     * Depending on the user's actions this may be a list of
     * files in a namespace, the meta editing dialog or
     * a message of referencing pages
     *
     * Only allowed in mediamanager.php
     *
     * @triggers MEDIAMANAGER_CONTENT_OUTPUT
     * @param bool $fromajax - set true when calling this function via ajax
     * @param string $sort
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function showContent($fromajax = false, $sort = 'natural')
    {
        global $IMG;
        global $AUTH;
        global $INUSE;
        global $NS;
        global $JUMPTO;
        /** @var Input $INPUT */
        global $INPUT;

        $do = $INPUT->extract('do')->str('do');
        if (in_array($do, ['save', 'cancel'])) $do = '';

        if (!$do) {
            if ($INPUT->bool('edit')) {
                $do = 'metaform';
            } elseif (is_array($INUSE)) {
                $do = 'filesinuse';
            } else {
                $do = 'filelist';
            }
        }

        // output the content pane, wrapped in an event.
        if (!$fromajax) echo '<div id="media__content">';
        $data = ['do' => $do];
        $evt = new Event('MEDIAMANAGER_CONTENT_OUTPUT', $data);
        if ($evt->advise_before()) {
            $do = $data['do'];
            if ($do == 'filesinuse') {
                media_filesinuse($INUSE, $IMG);
            } elseif ($do == 'filelist') {
                media_filelist($NS, $AUTH, $JUMPTO, false, $sort);
            } elseif ($do == 'searchlist') {
                media_searchlist($INPUT->str('q'), $NS, $AUTH);
            } else {
                msg('Unknown action ' . hsc($do), -1);
            }
        }
        $evt->advise_after();
        unset($evt);
        if (!$fromajax) echo '</div>';
    }

    /**
     * prints the namespace tree in the mediamanager popup
     *
     * Only allowed in mediamanager.php
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function showTree()
    {
        global $NS;
        echo '<div id="media__tree">';
        media_nstree($NS);
        echo '</div>';
    }
}
