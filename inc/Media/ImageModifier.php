<?php

namespace dokuwiki\Media;

use dokuwiki\Cache\CacheImageMod;
use dokuwiki\Logger;
use splitbrain\slika\Exception;
use splitbrain\slika\Slika;

/**
 * Resizes and crops images
 */
class ImageModifier
{
    /**
     * Resizes or crop the given image to the given size
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $file filename, path to file
     * @param string $ext  extension
     * @param int    $w    desired width
     * @param int    $h    desired height
     * @param bool   $crop should a center crop be used?
     * @param bool   $upscale when false, a smaller image is kept at its original size
     * @return string path to resized or original size if failed
     */
    public static function modify($file, $ext, $w, $h = 0, $crop = false, $upscale = true)
    {
        global $conf;
        if (!$h) $h = 0;
        // we wont scale up to infinity
        if ($w > 2000 || $h > 2000) return $file;

        $operation = $crop ? 'crop' : 'resize';

        $options = [
            'quality' => $conf['jpg_quality'],
            'imconvert' => $conf['im_convert'],
        ];

        $cache = new CacheImageMod($file, $w, $h, $ext, $crop, $upscale);
        if (!$cache->useCache()) {
            try {
                Slika::run($file, $options)
                     ->autorotate()
                     ->$operation($w, $h, $upscale)
                     ->save($cache->cache, $ext);
                if ($conf['fperm']) @chmod($cache->cache, $conf['fperm']);
            } catch (Exception $e) {
                Logger::debug($e->getMessage());
                return $file;
            }
        }

        return $cache->cache;
    }

    /**
     * Resizes the given image to the given size
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $file filename, path to file
     * @param string $ext  extension
     * @param int    $w    desired width
     * @param int    $h    desired height
     * @param bool   $upscale when false, a smaller image is kept at its original size
     * @return string path to resized or original size if failed
     */
    public static function resize($file, $ext, $w, $h = 0, $upscale = true)
    {
        return self::modify($file, $ext, $w, $h, false, $upscale);
    }

    /**
     * Center crops the given image to the wanted size
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $file filename, path to file
     * @param string $ext  extension
     * @param int    $w    desired width
     * @param int    $h    desired height
     * @return string path to resized or original size if failed
     */
    public static function crop($file, $ext, $w, $h = 0)
    {
        return self::modify($file, $ext, $w, $h, true);
    }
}
