<?php

namespace dokuwiki\File;

use SafeFN;

/**
 * Encodes UTF-8 file names for any filesystem
 */
class FileNameEncoder
{
    /**
     * @param string $encoding the option fnencode: 'utf-8' for none, 'safe' for SafeFN or 'url'
     */
    public function __construct(protected readonly string $encoding)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((string)$conf['fnencode']);
    }

    /**
     * Encode a UTF-8 filename to use on any filesystem
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @see    urlencode
     *
     * @param string $file file name
     * @param bool $safe if true, only encoded when non ASCII characters detected. This makes it safe to run it
     *                   multiple times on the same string.
     */
    public function encode(string $file, bool $safe = true): string
    {
        if ($this->encoding === 'utf-8' || ($safe && preg_match('#^[a-zA-Z0-9/_\-\.%]+$#', $file))) {
            return $file;
        }
        if ($this->encoding === 'safe') {
            return (string)SafeFN::encode($file);
        }
        return str_replace('%2F', '/', urlencode($file));
    }

    /**
     * Decode a filename back to UTF-8
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @see    urldecode
     */
    public function decode(string $file): string
    {
        return match ($this->encoding) {
            'utf-8' => $file,
            'safe' => (string)SafeFN::decode($file),
            default => urldecode($file),
        };
    }
}
