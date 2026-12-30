<?php

namespace dokuwiki\Auth;

use dokuwiki\PassHash;

/**
 * Creates and verifies password hashes
 */
class PasswordHash
{
    /**
     * Hash a password
     *
     * @param string|null $password null for a hash that no password matches
     * @param string $method one of the methods of PassHash without hash_
     * @param string|null $salt null for a random one
     * @return string|false false for an unknown method
     */
    public static function create(?string $password, string $method, ?string $salt = null): string|false
    {
        if ($password === null) {
            return DOKU_UNUSABLE_PASSWORD;
        }

        $passHash = new PassHash();
        $call = 'hash_' . $method;
        if (!method_exists($passHash, $call)) {
            msg("Unsupported crypt method $method", -1);
            return false;
        }

        /** @var string $hash */
        $hash = $passHash->$call($password, $salt);
        return $hash;
    }

    /**
     * Check a password against its hash
     */
    public static function verify(string $password, string $hash): bool
    {
        return $hash !== DOKU_UNUSABLE_PASSWORD && (new PassHash())->verify_hash($password, $hash);
    }
}
