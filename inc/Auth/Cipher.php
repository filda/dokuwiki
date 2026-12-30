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

        /*
        this uses the encrypted IV as IV as suggested in
        http://csrc.nist.gov/publications/nistpubs/800-38a/sp800-38a.pdf, Appendix C
        for unique but necessarily random IVs. The resulting ciphertext is
        compatible to ciphertext that was created using a "normal" IV.
        */
        return $this->getCipher($iv)->encrypt($iv . $data);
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
