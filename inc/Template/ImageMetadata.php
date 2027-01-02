<?php

namespace dokuwiki\Template;

use JpegMeta;

/**
 * Metadata of the image on the detail page
 */
class ImageMetadata
{
    /**
     * Returns the requested EXIF/IPTC tag from the current image
     *
     * If $tags is an array all given tags are tried until a
     * value is found. If no value is found $alt is returned.
     *
     * Which texts are known is defined in the functions _exifTagNames
     * and _iptcTagNames() in inc/jpeg.php (You need to prepend IPTC
     * to the names of the latter one)
     *
     * Only allowed in: detail.php
     *
     * @param array|string $tags tag or array of tags to try
     * @param string $alt alternative output if no data was found
     * @param null|string $src the image src, uses global $SRC if not given
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getTag($tags, $alt = '', $src = null)
    {
        // Init Exif Reader
        global $SRC, $imgMeta;

        if (is_null($src)) $src = $SRC;
        if (is_null($src)) return $alt;

        if (!isset($imgMeta)) {
            $imgMeta = new JpegMeta($src);
        }
        if ($imgMeta === false) return $alt;
        $info = cleanText($imgMeta->getField($tags));
        if (!$info) return $alt;
        return $info;
    }

    /**
     * Garbage collects up the open JpegMeta object.
     */
    public static function close()
    {
        global $imgMeta;
        $imgMeta = null;
    }

    /**
     * Prints a html description list of the metatags of the current image
     */
    public static function show()
    {
        global $lang;

        $tags = self::getTags();

        echo '<dl>';
        foreach ($tags as $tag) {
            $label = $lang[$tag['langkey']];
            if (!$label) $label = $tag['langkey'] . ':';

            echo '<dt>' . $label . '</dt><dd>';
            if ($tag['type'] == 'date') {
                echo dformat($tag['value']);
            } else {
                echo hsc($tag['value']);
            }
            echo '</dd>';
        }
        echo '</dl>';
    }

    /**
     * Returns metadata as configured in mediameta config file, ready for creating html
     *
     * @return array with arrays containing the entries:
     *   - string langkey  key to lookup in the $lang var, if not found printed as is
     *   - string type     type of value
     *   - string value    tag value (unescaped)
     */
    public static function getTags()
    {

        $config_files = getConfigFiles('mediameta');
        foreach ($config_files as $config_file) {
            if (file_exists($config_file)) {
                include($config_file);
            }
        }
        $tags = [];
        foreach ($fields as $tag) {
            $t = [];
            if (!empty($tag[0])) {
                $t = [$tag[0]];
            }
            if (isset($tag[3]) && is_array($tag[3])) {
                $t = array_merge($t, $tag[3]);
            }
            $value = self::getTag($t);
            if ($value) {
                $tags[] = ['langkey' => $tag[1], 'type' => $tag[2], 'value' => $value];
            }
        }
        return $tags;
    }
}
