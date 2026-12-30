<?php

namespace dokuwiki\Auth;

use dokuwiki\Extension\Event;

/**
 * Generates pronounceable passwords
 */
class PasswordGenerator
{
    /**
     * Create a pronouncable password
     *
     * The $foruser variable might be used by plugins to run additional password
     * policy checks, but is not used by the default implementation
     *
     * @param string $foruser username for which the password is generated
     * @return string  pronouncable password
     * @throws Exception
     *
     * @link     http://www.phpbuilder.com/annotate/message.php3?id=1014451
     * @triggers AUTH_PASSWORD_GENERATE
     *
     * @author   Andreas Gohr <andi@splitbrain.org>
     */
    public static function generate($foruser = '')
    {
        $data = [
            'password' => '',
            'foruser'  => $foruser
        ];

        $evt = new Event('AUTH_PASSWORD_GENERATE', $data);
        if ($evt->advise_before(true)) {
            $c = 'bcdfghjklmnprstvwz'; //consonants except hard to speak ones
            $v = 'aeiou'; //vowels
            $a = $c . $v; //both
            $s = '!$%&?+*~#-_:.;,'; // specials

            //use thre syllables...
            for ($i = 0; $i < 3; $i++) {
                $data['password'] .= $c[auth_random(0, strlen($c) - 1)];
                $data['password'] .= $v[auth_random(0, strlen($v) - 1)];
                $data['password'] .= $a[auth_random(0, strlen($a) - 1)];
            }
            //... and add a nice number and special
            $data['password'] .= $s[auth_random(0, strlen($s) - 1)] . auth_random(10, 99);
        }
        $evt->advise_after();

        return $data['password'];
    }
}
