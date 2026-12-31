<?php

namespace dokuwiki\Auth;

use dokuwiki\ErrorHandler;
use phpseclib3\Crypt\AES;
use phpseclib3\Exception\BadDecryptionException;

/**
 * Encrypts and decrypts texts with a secret
 *
 * The cipher is AES in the mode CBC, the key is derived from the secret with pbkdf2.
 */
class Cipher
{
    private const BLOCK_SIZE = 16;

    public function __construct(private readonly string $secret)
    {
    }

    public function encrypt(string $data): string
    {
        $iv = random_bytes(self::BLOCK_SIZE);
        return $iv . $this->getCipher($iv)->encrypt($data);
    }

    /**
     * @return string|null null when the text is damaged or the secret is wrong
     */
    public function decrypt(string $ciphertext): ?string
    {
        $length = strlen($ciphertext);
        if ($length < 2 * self::BLOCK_SIZE || $length % self::BLOCK_SIZE !== 0) {
            return null;
        }

        try {
            return $this->getCipher(substr($ciphertext, 0, self::BLOCK_SIZE))
                ->decrypt(substr($ciphertext, self::BLOCK_SIZE));
        } catch (BadDecryptionException $e) {
            ErrorHandler::logException($e);
            return null;
        }
    }

    private function getCipher(string $iv): AES
    {
        $cipher = new AES('cbc');
        $cipher->setPassword($this->secret, 'pbkdf2', 'sha1', 'phpseclib');
        $cipher->setIV($iv);
        return $cipher;
    }
}
