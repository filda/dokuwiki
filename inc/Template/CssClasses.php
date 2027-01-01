<?php

namespace dokuwiki\Template;

use dokuwiki\Input\Input;

/**
 * CSS classes that describe the page
 */
class CssClasses
{
    /**
     * Return useful layout classes
     *
     * @return string
     *
     * @author Anika Henke <anika@selfthinker.org>
     */
    public static function get()
    {
        global $ACT, $conf, $ID, $INFO;
        /** @var Input $INPUT */
        global $INPUT;

        $classes = [
            'dokuwiki',
            'mode_' . $ACT,
            'tpl_' . $conf['template'],
            $INPUT->server->bool('REMOTE_USER') ? 'loggedIn' : '',
            (isset($INFO['exists']) && $INFO['exists']) ? '' : 'notFound',
            ($ID == $conf['start']) ? 'home' : ''
        ];
        return implode(' ', $classes);
    }
}
