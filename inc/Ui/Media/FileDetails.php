<?php

namespace dokuwiki\Ui\Media;

use JpegMeta;
use dokuwiki\Search\MetadataSearch;

/**
 * Metadata, references and icon of a media file
 */
class FileDetails
{
    /**
     * Lists pages which currently use a media file selected for deletion
     *
     * References uses the same visual as search results and share
     * their CSS tags except pagenames won't be links.
     *
     * @author Matthias Grimm <matthiasgrimm@users.sourceforge.net>
     *
     * @param array $data
     * @param string $id
     */
    public static function showReferences($data, $id)
    {
        global $lang;
        echo '<h1>' . $lang['reference'] . ' <code>' . hsc(noNS($id)) . '</code></h1>';
        echo '<p>' . hsc($lang['ref_inuse']) . '</p>';

        $hidden = 0; //count of hits without read permission
        foreach ($data as $row) {
            if (auth_quickaclcheck($row) >= AUTH_READ && isVisiblePage($row)) {
                echo '<div class="search_result">';
                echo '<span class="mediaref_ref">' . hsc($row) . '</span>';
                echo '</div>';
            } else $hidden++;
        }
        if ($hidden) {
            echo '<div class="mediaref_hidden">' . $lang['ref_hidden'] . '</div>';
        }
    }

    /**
     * Returns the requested EXIF/IPTC tag from the image meta
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param array    $tags array with tags, first existing is returned
     * @param JpegMeta $meta
     * @param string   $alt  alternative value
     * @return string
     */
    public static function getTag($tags, $meta = false, $alt = '')
    {
        if (!$meta) return $alt;
        $info = $meta->getField($tags);
        if (!$info) return $alt;
        return $info;
    }

    /**
     * Returns mediafile tags
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param JpegMeta $meta
     * @return array list of tags of the mediafile
     */
    public static function getTags($meta)
    {
        // load the field descriptions
        static $fields = null;
        if (is_null($fields)) {
            $config_files = getConfigFiles('mediameta');
            foreach ($config_files as $config_file) {
                if (file_exists($config_file)) include($config_file);
            }
        }

        $tags = [];

        foreach ($fields as $tag) {
            $t = [];
            if (!empty($tag[0])) $t = [$tag[0]];
            if (isset($tag[3]) && is_array($tag[3])) $t = array_merge($t, $tag[3]);
            $value = self::getTag($t, $meta);
            $tags[] = ['tag' => $tag, 'value' => $value];
        }

        return $tags;
    }

    /**
     * Prints mediafile tags
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string        $image image id
     * @param int           $auth  permission level
     * @param string|int    $rev   revision timestamp, or empty string
     * @param bool|JpegMeta $meta  image object, or create one if false
     */
    public static function show($image, $auth, $rev = '', $meta = false)
    {
        global $lang;

        if (!$meta) $meta = new JpegMeta(mediaFN($image, $rev));
        $tags = self::getTags($meta);

        echo '<dl>' . NL;
        foreach ($tags as $tag) {
            if ($tag['value']) {
                $value = cleanText($tag['value']);
                echo '<dt>' . $lang[$tag['tag'][1]] . '</dt><dd>';
                if ($tag['tag'][2] == 'date') {
                    echo dformat($value);
                } else {
                    echo hsc($value);
                }
                echo '</dd>' . NL;
            }
        }
        echo '</dl>' . NL;
        echo '<dl>' . NL;
        echo '<dt>' . $lang['reference'] . ':</dt>';
        $media_usage = (new MetadataSearch())->mediause($image);
        if ($media_usage !== []) {
            foreach ($media_usage as $path) {
                echo '<dd>' . html_wikilink($path) . '</dd>';
            }
        } else {
            echo '<dd>' . $lang['nothingfound'] . '</dd>';
        }
        echo '</dl>' . NL;
    }

    /**
     * Display a media icon
     *
     * @param string $filename media id
     * @param string $size     the size subfolder, if not specified 16x16 is used
     * @return string html
     */
    public static function getIcon($filename, $size = '')
    {
        [$ext] = mimetype(mediaFN($filename), false);

        if (file_exists(DOKU_INC . 'lib/images/fileicons/' . $size . '/' . $ext . '.png')) {
            $icon = DOKU_BASE . 'lib/images/fileicons/' . $size . '/' . $ext . '.png';
        } else {
            $icon = DOKU_BASE . 'lib/images/fileicons/' . $size . '/file.png';
        }

        return '<img src="' . $icon . '" alt="' . $filename . '" class="icon" />';
    }
}
