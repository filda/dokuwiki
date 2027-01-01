<?php

namespace dokuwiki\Link;

/**
 * Image of the license of the wiki
 */
class LicenseImage
{
    /**
     * @param array<string, mixed> $licenses
     */
    public function __construct(private readonly string $license, private readonly array $licenses)
    {
    }

    public static function fromConfig(): self
    {
        global $conf, $license;

        return new self($conf['license'], $license);
    }

    /**
     * Returns the path to a image file for the currently chosen license.
     * When no image exists, returns an empty string
     *
     * @param string $type - type of image 'badge' or 'button'
     * @return string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public function getPath($type)
    {
        if (!$this->license) return '';
        if (!is_array($this->licenses[$this->license])) return '';
        $try = [];
        $try[] = 'lib/images/license/' . $type . '/' . $this->license . '.png';
        $try[] = 'lib/images/license/' . $type . '/' . $this->license . '.gif';
        if (str_starts_with($this->license, 'cc-')) {
            $try[] = 'lib/images/license/' . $type . '/cc.png';
        }
        foreach ($try as $src) {
            if (file_exists(DOKU_INC . $src)) return $src;
        }
        return '';
    }
}
