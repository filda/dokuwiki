<?php

namespace dokuwiki\Info;

use dokuwiki\Input\Input;

/**
 * What the current user may do with a page or a namespace
 */
class UserInfo
{
    public function __construct(private readonly Input $input, private readonly mixed $user)
    {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $USERINFO, $INPUT;

        return new self($INPUT, $USERINFO);
    }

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
    public function get($id, $htmlClient = true)
    {
        // set info about manager/admin status.
        $info = [];
        $info['isadmin'] = false;
        $info['ismanager'] = false;
        if ($this->input->server->has('REMOTE_USER')) {
            $info['userinfo'] = $this->user;
            $info['perm'] = auth_quickaclcheck($id);
            $info['client'] = $this->input->server->str('REMOTE_USER');

            if ($info['perm'] == AUTH_ADMIN) {
                $info['isadmin'] = true;
                $info['ismanager'] = true;
            } elseif (auth_ismanager()) {
                $info['ismanager'] = true;
            }

            // if some outside auth were used only REMOTE_USER is set
            if (empty($info['userinfo']['name'])) {
                $info['userinfo']['name'] = $this->input->server->str('REMOTE_USER');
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
