<?php

namespace dokuwiki\Auth;

use dokuwiki\ErrorHandler;
use phpseclib3\Crypt\AES;
use phpseclib3\Exception\BadDecryptionException;

/**
 * Encrypts and decrypts texts with a secret
 */
class Cipher
{
    /**
     * Encrypt data using the given secret using AES
     *
     * The mode is CBC with a random initialization vector, the key is derived
     * using pbkdf2.
     *
     * @param string $data The data that shall be encrypted
     * @param string $secret The secret/password that shall be used
     * @return string The ciphertext
     * @throws Exception
     */
    public static function encrypt($data, $secret)
    {
        $iv     = auth_randombytes(16);
        $cipher = new AES('cbc');
        $cipher->setPassword($secret, 'pbkdf2', 'sha1', 'phpseclib');
        $cipher->setIV($iv);

        /*
        this uses the encrypted IV as IV as suggested in
        http://csrc.nist.gov/publications/nistpubs/800-38a/sp800-38a.pdf, Appendix C
        for unique but necessarily random IVs. The resulting ciphertext is
        compatible to ciphertext that was created using a "normal" IV.
        */
        return $cipher->encrypt($iv . $data);
    }

    /**
     * Decrypt the given AES ciphertext
     *
     * The mode is CBC, the key is derived using pbkdf2
     *
     * @param string $ciphertext The encrypted data
     * @param string $secret     The secret/password that shall be used
     * @return string|null The decrypted data
     */
    public static function decrypt($ciphertext, $secret)
    {
        $iv     = substr($ciphertext, 0, 16);
        $cipher = new AES('cbc');
        $cipher->setPassword($secret, 'pbkdf2', 'sha1', 'phpseclib');
        $cipher->setIV($iv);

        try {
            return $cipher->decrypt(substr($ciphertext, 16));
        } catch (BadDecryptionException $e) {
            ErrorHandler::logException($e);
            return null;
        }
    }
}
