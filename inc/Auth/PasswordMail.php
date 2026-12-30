<?php

namespace dokuwiki\Auth;

use Mailer;
use dokuwiki\Extension\AuthPlugin;

/**
 * Sends a password to its user
 */
class PasswordMail
{
    /**
     * Sends a password to the given user
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $user Login name of the user
     * @param string $password The new password in clear text
     * @return bool  true on success
     */
    public static function send($user, $password)
    {
        global $lang;
        /* @var AuthPlugin $auth */
        global $auth;
        if (!$auth instanceof AuthPlugin) return false;

        $user     = $auth->cleanUser($user);
        $account = User::load($user, false);

        if (!$account?->getMail()) return false;

        $text = rawLocale('password');
        $trep = [
            'FULLNAME' => $account->getFullName(),
            'LOGIN'    => $user,
            'PASSWORD' => $password
        ];

        $mail = new Mailer();
        $mail->to($mail->getCleanName($account->getFullName()) . ' <' . $account->getMail() . '>');
        $mail->subject($lang['regpwmail']);
        $mail->setBody($text, $trep);
        return $mail->send();
    }
}
