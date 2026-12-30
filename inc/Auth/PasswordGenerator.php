<?php

namespace dokuwiki\Auth;

use dokuwiki\Extension\Event;

/**
 * Generates pronounceable passwords
 */
class PasswordGenerator
{
    private const CONSONANTS = 'bcdfghjklmnprstvwz'; // without the ones that are hard to speak

    private const VOWELS = 'aeiou';

    private const SPECIALS = '!$%&?+*~#-_:.;,';

    /**
     * Generate a password
     *
     * @param string $user the name is for plugins that check their own password policy
     * @return string
     * @triggers AUTH_PASSWORD_GENERATE
     */
    public static function generate(string $user = ''): string
    {
        $data = ['password' => '', 'foruser' => $user];

        $event = new Event('AUTH_PASSWORD_GENERATE', $data);
        /** @var array{password: string, foruser: string} $data */
        if ($event->advise_before(true)) {
            $data['password'] .= self::getSyllable() . self::getSyllable() . self::getSyllable()
                . self::getCharacter(self::SPECIALS) . random_int(10, 99);
        }
        $event->advise_after();

        return $data['password'];
    }

    private static function getSyllable(): string
    {
        return self::getCharacter(self::CONSONANTS)
            . self::getCharacter(self::VOWELS)
            . self::getCharacter(self::CONSONANTS . self::VOWELS);
    }

    private static function getCharacter(string $characters): string
    {
        return $characters[random_int(0, strlen($characters) - 1)];
    }
}
