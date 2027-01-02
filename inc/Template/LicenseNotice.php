<?php

namespace dokuwiki\Template;

/**
 * License of the wiki
 */
class LicenseNotice
{
    /**
     * @param array<string, mixed> $licenses
     */
    public function __construct(
        private readonly string $license,
        private readonly array $licenses,
        private readonly string $target
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf, $license;

        return new self((string)$conf['license'], $license, (string)$conf['target']['extern']);
    }

    /**
     * Print a informational line about the used license
     *
     * @param string $img print image? (|button|badge)
     * @param bool $imgonly skip the textual description?
     * @param bool $return when true don't print, but return HTML
     * @param bool $wrap wrap in div with class="license"?
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function show($img = 'badge', $imgonly = false, $return = false, $wrap = true)
    {
        global $lang;
        if (!$this->license) return '';
        if (!is_array($this->licenses[$this->license])) return '';
        $lic = $this->licenses[$this->license];
        $target = ($this->target) ? ' target="' . $this->target . '"' : '';

        $out = '';
        if ($wrap) $out .= '<div class="license">';
        if ($img) {
            $src = license_img($img);
            if ($src) {
                $out .= '<a href="' . $lic['url'] . '" rel="license"' . $target;
                $out .= '><img src="' . DOKU_BASE . $src . '" alt="' . $lic['name'] . '" /></a>';
                if (!$imgonly) $out .= ' ';
            }
        }
        if (!$imgonly) {
            $out .= $lang['license'] . ' ';
            $out .= '<bdi><a href="' . $lic['url'] . '" rel="license" class="urlextern"' . $target;
            $out .= '>' . $lic['name'] . '</a></bdi>';
        }
        if ($wrap) $out .= '</div>';

        if ($return) return $out;
        echo $out;
        return '';
    }
}
