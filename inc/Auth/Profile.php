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
     * @param AuthPlugin $auth
     * @param Input $input
     * @param bool $confirm true to ask for the current password
     */
    public function __construct(
        private readonly AuthPlugin $auth,
        private readonly Input $input,
        private readonly bool $confirm
    ) {
    }

    /**
     * Update user profile
     *
     * @throws Exception
     *
     * @author    Christopher Smith <chris@jalakai.co.uk>
     */
    public function update()
    {
        global $lang;

        if (!$this->input->post->bool('save')) return false;
        if (!checkSecurityToken()) return false;

        if (!actionOK('profile')) {
            msg($lang['profna'], -1);
            return false;
        }

        $changes         = [];
        $changes['pass'] = $this->input->post->str('newpass');
        $changes['name'] = $this->input->post->str('fullname');
        $changes['mail'] = $this->input->post->str('email');

        // check misspelled passwords
        if ($changes['pass'] !== $this->input->post->str('passchk')) {
            msg($lang['regbadpass'], -1);
            return false;
        }

        // clean fullname and email
        $changes['name'] = trim(preg_replace('/[\x00-\x1f:<>&%,;]+/', '', $changes['name']));
        $changes['mail'] = trim(preg_replace('/[\x00-\x1f:<>&%,;]+/', '', $changes['mail']));

        // no empty name and email (except the backend doesn't support them)
        if (
            (empty($changes['name']) && $this->auth->canDo('modName')) ||
            (empty($changes['mail']) && $this->auth->canDo('modMail'))
        ) {
            msg($lang['profnoempty'], -1);
            return false;
        }
        if (!MailUtils::isValid($changes['mail']) && $this->auth->canDo('modMail')) {
            msg($lang['regbadmail'], -1);
            return false;
        }

        $changes = array_filter($changes);

        // check for unavailable capabilities
        if (!$this->auth->canDo('modName')) unset($changes['name']);
        if (!$this->auth->canDo('modMail')) unset($changes['mail']);
        if (!$this->auth->canDo('modPass')) unset($changes['pass']);

        // anything to do?
        if ($changes === []) {
            msg($lang['profnochange'], -1);
            return false;
        }

        if ($this->confirm) {
            if (!$this->auth->checkPass($this->input->server->str('REMOTE_USER'), $this->input->post->str('oldpass'))) {
                msg($lang['badpassconfirm'], -1);
                return false;
            }
        }

        if (!$this->auth->triggerUserMod('modify', [$this->input->server->str('REMOTE_USER'), &$changes])) {
            msg($lang['proffail'], -1);
            return false;
        }

        if (array_key_exists('pass', $changes) && $changes['pass']) {
            // update cookie and session with the changed data
            [/* user */, $sticky, /* pass */] = LoginCookie::get();
            $pass = auth_encrypt($changes['pass'], auth_cookiesalt(!$sticky, true));
            auth_setCookie($this->input->server->str('REMOTE_USER'), $pass, (bool) $sticky);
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
    public function delete()
    {
        global $lang;

        if (!$this->input->post->bool('delete')) return false;
        if (!checkSecurityToken()) return false;

        // action prevented or auth module disallows
        if (!actionOK('profile_delete') || !$this->auth->canDo('delUser')) {
            msg($lang['profnodelete'], -1);
            return false;
        }

        if (!$this->input->post->bool('confirm_delete')) {
            msg($lang['profconfdeletemissing'], -1);
            return false;
        }

        if ($this->confirm) {
            if (!$this->auth->checkPass($this->input->server->str('REMOTE_USER'), $this->input->post->str('oldpass'))) {
                msg($lang['badpassconfirm'], -1);
                return false;
            }
        }

        $deleted = [];
        $deleted[] = $this->input->server->str('REMOTE_USER');
        if ($this->auth->triggerUserMod('delete', [$deleted])) {
            // force and immediate logout including removing the sticky cookie
            auth_logoff();
            return true;
        }

        return false;
    }
}
