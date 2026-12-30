<?php

namespace dokuwiki\Auth;

/**
 * The secret that encrypts the password in the login cookie
 */
class CookieSalt
{
    public function __construct(private readonly string $metaDir)
    {
    }

    /**
     * Read the secret, a missing one is created
     *
     * @param bool $secure true to ignore the short secret of older versions in _htcookiesalt
     * @return string
     */
    public function get(bool $secure = false): string
    {
        $file = $this->metaDir . '/_htcookiesalt';
        if ($secure || !file_exists($file)) {
            $file = $this->metaDir . '/_htcookiesalt2';
        }

        $salt = (string)io_readFile($file);
        if ($salt === '') {
            $salt = bin2hex(random_bytes(64));
            io_saveFile($file, $salt);
        }
        return $salt;
    }
}
