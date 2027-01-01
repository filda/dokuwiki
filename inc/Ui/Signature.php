<?php

namespace dokuwiki\Ui;

use dokuwiki\Input\Input;

/**
 * Signature that the editor inserts
 */
class Signature
{
    /**
     * prepares the signature string as configured in the config
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function get()
    {
        global $conf;
        global $INFO;
        /** @var Input $INPUT */
        global $INPUT;

        $sig = $conf['signature'];
        $sig = dformat(null, $sig);
        $sig = str_replace('@USER@', $INPUT->server->str('REMOTE_USER'), $sig);
        if (is_null($INFO)) {
            $sig = str_replace(['@NAME@', '@MAIL@'], '', $sig);
        } else {
            $sig = str_replace('@NAME@', $INFO['userinfo']['name'] ?? "", $sig);
            $sig = str_replace('@MAIL@', $INFO['userinfo']['mail'] ?? "", $sig);
        }
        $sig = str_replace('@DATE@', dformat(), $sig);
        $sig = str_replace('\\\\n', '\\n', $sig);
        return json_encode($sig, JSON_THROW_ON_ERROR);
    }
}
