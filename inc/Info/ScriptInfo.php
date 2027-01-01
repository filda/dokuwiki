<?php

namespace dokuwiki\Info;

/**
 * State of the page for the scripts in the browser
 */
class ScriptInfo
{
    /**
     * Initialize and/or fill global $JSINFO with some basic info to be given to javascript
     */
    public static function fill()
    {
        global $JSINFO, $ID, $INFO, $ACT;

        if (!is_array($JSINFO)) {
            $JSINFO = [];
        }
        //export minimal info to JS, plugins can add more
        $JSINFO['id'] = $ID;
        $JSINFO['namespace'] = isset($INFO) ? (string)$INFO['namespace'] : '';
        $JSINFO['ACT'] = act_clean($ACT);
        $JSINFO['useHeadingNavigation'] = (int)useHeading('navigation');
        $JSINFO['useHeadingContent'] = (int)useHeading('content');
    }
}
