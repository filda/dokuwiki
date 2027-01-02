<?php

namespace dokuwiki\Template;

use dokuwiki\Input\Input;

/**
 * Files of a namespace in the full screen media manager
 */
class MediaFilePanel
{
    /**
     * Prints the central column in full-screen media manager
     * Depending on the opened tab this may be a list of
     * files in a namespace, upload form or search form
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     */
    public static function show()
    {
        global $AUTH;
        global $NS;
        global $JUMPTO;
        global $lang;
        /** @var Input $INPUT */
        global $INPUT;

        $opened_tab = $INPUT->str('tab_files');
        if (!$opened_tab || !in_array($opened_tab, ['files', 'upload', 'search'])) $opened_tab = 'files';
        if ($INPUT->str('mediado') == 'update') $opened_tab = 'upload';

        echo '<h2 class="a11y">' . $lang['mediaselect'] . '</h2>' . NL;

        media_tabs_files($opened_tab);

        echo '<div class="panelHeader">' . NL;
        echo '<h3>';
        $tabTitle = $NS ?: '[' . $lang['mediaroot'] . ']';
        printf($lang['media_' . $opened_tab], '<strong>' . hsc($tabTitle) . '</strong>');
        echo '</h3>' . NL;
        if ($opened_tab === 'search' || $opened_tab === 'files') {
            media_tab_files_options();
        }
        echo '</div>' . NL;

        echo '<div class="panelContent">' . NL;
        if ($opened_tab == 'files') {
            media_tab_files($NS, $AUTH, $JUMPTO);
        } elseif ($opened_tab == 'upload') {
            media_tab_upload($NS, $AUTH, $JUMPTO);
        } elseif ($opened_tab == 'search') {
            media_tab_search($NS, $AUTH);
        }
        echo '</div>' . NL;
    }
}
