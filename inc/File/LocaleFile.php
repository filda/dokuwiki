<?php

namespace dokuwiki\File;

/**
 * The localized texts
 */
class LocaleFile
{
    /**
     * @param string $localDir the directory with the texts changed in this wiki, with a trailing slash
     * @param string $coreDir the directory with the texts of DokuWiki, with a trailing slash
     * @param string $language the language of the wiki
     */
    public function __construct(
        protected readonly string $localDir,
        protected readonly string $coreDir,
        protected readonly string $language
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self(DOKU_CONF . 'lang/', DOKU_INC . 'inc/lang/', (string)$conf['lang']);
    }

    /**
     * Returns the full filepath to a localized file if local
     * version isn't found the english one is returned
     *
     * @param string $id The id of the local file
     * @param string $extension The file extension (usually txt)
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function getPath(string $id, string $extension = 'txt'): string
    {
        $file = $this->language . '/' . $id . '.' . $extension;
        foreach ([$this->localDir, $this->coreDir] as $directory) {
            if (file_exists($directory . $file)) {
                return $directory . $file;
            }
        }
        return $this->coreDir . 'en/' . $id . '.' . $extension;
    }
}
