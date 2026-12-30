<?php

namespace dokuwiki\Auth;

use Exception;
use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Input\Input;
use dokuwiki\MailUtils;
use dokuwiki\Session;

/**
 * Changes that users make to their own account
 */
class Profile
{
    /**
     * Update user profile
     *
     * @throws Exception
     *
     * @author    Christopher Smith <chris@jalakai.co.uk>
     */
    public static function update()
    {
        global $conf;
        global $lang;
        /* @var AuthPlugin $auth */
        global $auth;
        /* @var Input $INPUT */
        global $INPUT;

        if (!$INPUT->post->bool('save')) return false;
        if (!checkSecurityToken()) return false;

        if (!actionOK('profile')) {
            msg($lang['profna'], -1);
            return false;
        }

        $changes         = [];
        $changes['pass'] = $INPUT->post->str('newpass');
        $changes['name'] = $INPUT->post->str('fullname');
        $changes['mail'] = $INPUT->post->str('email');

        // check misspelled passwords
        if ($changes['pass'] != $INPUT->post->str('passchk')) {
            msg($lang['regbadpass'], -1);
            return false;
        }

        // clean fullname and email
        $changes['name'] = trim(preg_replace('/[\x00-\x1f:<>&%,;]+/', '', $changes['name']));
        $changes['mail'] = trim(preg_replace('/[\x00-\x1f:<>&%,;]+/', '', $changes['mail']));

        // no empty name and email (except the backend doesn't support them)
        if (
            (empty($changes['name']) && $auth->canDo('modName')) ||
            (empty($changes['mail']) && $auth->canDo('modMail'))
        ) {
            msg($lang['profnoempty'], -1);
            return false;
        }
        if (!MailUtils::isValid($changes['mail']) && $auth->canDo('modMail')) {
            msg($lang['regbadmail'], -1);
            return false;
        }

        $changes = array_filter($changes);

        // check for unavailable capabilities
        if (!$auth->canDo('modName')) unset($changes['name']);
        if (!$auth->canDo('modMail')) unset($changes['mail']);
        if (!$auth->canDo('modPass')) unset($changes['pass']);

        // anything to do?
        if ($changes === []) {
            msg($lang['profnochange'], -1);
            return false;
        }

        if ($conf['profileconfirm']) {
            if (!$auth->checkPass($INPUT->server->str('REMOTE_USER'), $INPUT->post->str('oldpass'))) {
                msg($lang['badpassconfirm'], -1);
                return false;
            }
        }

        if (!$auth->triggerUserMod('modify', [$INPUT->server->str('REMOTE_USER'), &$changes])) {
            msg($lang['proffail'], -1);
            return false;
        }

        if (array_key_exists('pass', $changes) && $changes['pass']) {
            // update cookie and session with the changed data
            [/* user */, $sticky, /* pass */] = LoginCookie::get();
            $pass = auth_encrypt($changes['pass'], auth_cookiesalt(!$sticky, true));
            Login::setCookie($INPUT->server->str('REMOTE_USER'), $pass, (bool) $sticky);
        } else {
            // invalidate session cache
            $session = Session::getInstance();
            $session->set('auth', array_merge($session->get('auth', []), ['time' => 0]));
        }

        return true;
    }

    /**
     * Delete the current logged-in user
     *
     * @return bool true on success, false on any error
     */
    public static function delete()
    {
        global $conf;
        global $lang;
        /* @var AuthPlugin $auth */
        global $auth;
        /* @var Input $INPUT */
        global $INPUT;

        if (!$INPUT->post->bool('delete')) return false;
        if (!checkSecurityToken()) return false;

        // action prevented or auth module disallows
        if (!actionOK('profile_delete') || !$auth->canDo('delUser')) {
            msg($lang['profnodelete'], -1);
            return false;
        }

        if (!$INPUT->post->bool('confirm_delete')) {
            msg($lang['profconfdeletemissing'], -1);
            return false;
        }

        if ($conf['profileconfirm']) {
            if (!$auth->checkPass($INPUT->server->str('REMOTE_USER'), $INPUT->post->str('oldpass'))) {
                msg($lang['badpassconfirm'], -1);
                return false;
            }
        }

        $deleted = [];
        $deleted[] = $INPUT->server->str('REMOTE_USER');
        if ($auth->triggerUserMod('delete', [$deleted])) {
            // force and immediate logout including removing the sticky cookie
            Login::logoff();
            return true;
        }

        return false;
    }
}
