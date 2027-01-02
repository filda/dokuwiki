<?php

namespace dokuwiki\Template;

/**
 * Full screen media manager
 */
class MediaPage
{
    /**
     * Prints full-screen media manager
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     */
    public static function show()
    {
        global $NS, $IMG, $JUMPTO, $REV, $lang, $fullscreen, $INPUT;
        $fullscreen = true;
        require_once DOKU_INC . 'lib/exe/mediamanager.php';

        $rev = '';
        $image = cleanID($INPUT->str('image'));
        if (isset($IMG)) $image = $IMG;
        if (isset($JUMPTO)) $image = $JUMPTO;
        if (isset($REV) && !$JUMPTO) $rev = $REV;

        echo '<div id="mediamanager__page">' . NL;
        echo '<h1>' . $lang['btn_media'] . '</h1>' . NL;
        html_msgarea();

        echo '<div class="panel namespaces">' . NL;
        echo '<h2>' . $lang['namespaces'] . '</h2>' . NL;
        echo '<div class="panelHeader">';
        echo $lang['media_namespaces'];
        echo '</div>' . NL;

        echo '<div class="panelContent" id="media__tree">' . NL;
        media_nstree($NS);
        echo '</div>' . NL;
        echo '</div>' . NL;

        echo '<div class="panel filelist">' . NL;
        MediaFilePanel::fromRequest()->show();
        echo '</div>' . NL;

        echo '<div class="panel file">' . NL;
        echo '<h2 class="a11y">' . $lang['media_file'] . '</h2>' . NL;
        MediaDetailPanel::fromRequest()->show($image, $rev);
        echo '</div>' . NL;

        echo '</div>' . NL;
    }
}
