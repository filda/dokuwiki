<?php

namespace dokuwiki\File;

/**
 * The names of the cache files
 */
class CacheFile
{
    public function __construct(protected readonly string $cacheDir)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((string)$conf['cachedir']);
    }

    /**
     * Returns the name of a cachefile from given data
     *
     * The needed directory is created by this function!
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $data This data is used to create a unique md5 name
     * @param string $extension This is appended to the filename if given
     */
    public function getPath(string $data, string $extension = ''): string
    {
        $hash = md5($data); // NOSONAR only a file name
        $file = $this->cacheDir . '/' . $hash[0] . '/' . $hash . $extension;
        io_makeFileDir($file);
        return $file;
    }
}
