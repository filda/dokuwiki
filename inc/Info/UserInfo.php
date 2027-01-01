<?php

namespace dokuwiki\Info;

use dokuwiki\Input\Input;

/**
 * What the current user may do with a page or a namespace
 */
class UserInfo
{
    /**
     * Determine basic information for a request of $id
     *
     * @param string $id pageid
     * @param bool $htmlClient add info about whether is mobile browser
     * @return array with info for a request of $id
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function get($id, $htmlClient = true)
    {
        global $USERINFO;
        /* @var Input $INPUT */
        global $INPUT;

        // set info about manager/admin status.
        $info = [];
        $info['isadmin'] = false;
        $info['ismanager'] = false;
        if ($INPUT->server->has('REMOTE_USER')) {
            $info['userinfo'] = $USERINFO;
            $info['perm'] = auth_quickaclcheck($id);
            $info['client'] = $INPUT->server->str('REMOTE_USER');

            if ($info['perm'] == AUTH_ADMIN) {
                $info['isadmin'] = true;
                $info['ismanager'] = true;
            } elseif (auth_ismanager()) {
                $info['ismanager'] = true;
            }

            // if some outside auth were used only REMOTE_USER is set
            if (empty($info['userinfo']['name'])) {
                $info['userinfo']['name'] = $INPUT->server->str('REMOTE_USER');
            }
        } else {
            $info['perm'] = auth_aclcheck($id, '', null);
            $info['client'] = clientIP(true);
        }

        $info['namespace'] = getNS($id);

        // mobile detection
        if ($htmlClient) {
            $info['ismobile'] = clientismobile();
        }

        return $info;
    }
}
