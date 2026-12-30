<?php

namespace dokuwiki\Id;

use dokuwiki\Utf8\Clean;
use dokuwiki\Utf8\PhpString;

/**
 * Removes unwanted characters from IDs
 */
class IdCleaner
{
    /**
     * @param string $separator replaces unwanted characters, the option sepchar
     * @param bool $useSlash a slash separates namespaces, too
     * @param int $deaccent 0 keeps accented characters, 1 removes the accents, 2 also romanizes
     */
    public function __construct(
        protected readonly string $separator,
        protected readonly bool $useSlash = false,
        protected readonly int $deaccent = 1
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((string)$conf['sepchar'], (bool)$conf['useslash'], (int)$conf['deaccent']);
    }

    /**
     * Remove unwanted chars from ID
     *
     * Cleans a given ID to only use allowed characters. Accented characters are
     * converted to unaccented ones
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $rawId The pageid to clean
     * @param bool $ascii Force ASCII
     */
    public function clean(string $rawId, bool $ascii = false): string
    {
        $id = PhpString::strtolower(trim($rawId));

        //alternative namespace seperator
        $id = strtr($id, ';/', $this->useSlash ? '::' : ':' . $this->separator);

        if ($this->deaccent === 2 || $ascii) {
            $id = Clean::romanize($id);
        }
        if ($this->deaccent || $ascii) {
            $id = Clean::deaccent($id, -1);
        }

        //remove specials
        $id = Clean::stripspecials($id, $this->separator, '\*');
        if ($ascii) {
            $id = Clean::strip($id);
        }

        //clean up
        $id = (string)preg_replace('#\\' . $this->separator . '+#', $this->separator, $id);
        $id = (string)preg_replace('#:+#', ':', $id);
        $id = trim($id, ':._-');
        $id = (string)preg_replace('#:[:\._\-]+#', ':', $id);
        return (string)preg_replace('#[:\._\-]+:#', ':', $id);
    }
}
