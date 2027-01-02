<?php

namespace dokuwiki\Template;

/**
 * License of the wiki
 */
class LicenseNotice
{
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
    public static function show($img = 'badge', $imgonly = false, $return = false, $wrap = true)
    {
        global $license;
        global $conf;
        global $lang;
        if (!$conf['license']) return '';
        if (!is_array($license[$conf['license']])) return '';
        $lic = $license[$conf['license']];
        $target = ($conf['target']['extern']) ? ' target="' . $conf['target']['extern'] . '"' : '';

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
