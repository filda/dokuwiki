<?php

namespace dokuwiki;

/**
 * Name of an action as it comes from the request
 */
class ActionName
{
    /**
     * Sanitize the action command
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param mixed $act
     * @return string
     */
    public static function clean($act)
    {
        // check if the action was given as array key
        if (is_array($act)) {
            $act = array_key_first($act);
        }

        // no action given
        if (!is_scalar($act)) return 'show';

        //remove all bad chars
        $act = strtolower((string)$act);
        $act = preg_replace('/[^1-9a-z_]+/', '', $act);

        if ($act == 'export_html') $act = 'export_xhtml';
        if ($act == 'export_htmlbody') $act = 'export_xhtmlbody';

        if ($act === '') return 'show';
        return $act;
    }
}
