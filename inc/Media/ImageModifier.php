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
     * @param int $quality of JPEG images in percent
     * @param string $imConvert path of the ImageMagick program, empty for libGD
     * @param int $permissions of the files, 0 to keep the ones of the system
     */
    public function __construct(
        private readonly int $quality,
        private readonly string $imConvert,
        private readonly int $permissions
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((int)$conf['jpg_quality'], (string)$conf['im_convert'], (int)$conf['fperm']);
    }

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
    public function modify($file, $ext, $w, $h = 0, $crop = false, $upscale = true)
    {
        if (!$h) $h = 0;
        // we wont scale up to infinity
        if ($w > 2000 || $h > 2000) return $file;

        $operation = $crop ? 'crop' : 'resize';

        $options = [
            'quality' => $this->quality,
            'imconvert' => $this->imConvert,
        ];

        $cache = new CacheImageMod($file, $w, $h, $ext, $crop, $upscale);
        if (!$cache->useCache()) {
            try {
                Slika::run($file, $options)
                     ->autorotate()
                     ->$operation($w, $h, $upscale)
                     ->save($cache->cache, $ext);
                if ($this->permissions) @chmod($cache->cache, $this->permissions);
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
    public function resize($file, $ext, $w, $h = 0, $upscale = true)
    {
        return $this->modify($file, $ext, $w, $h, false, $upscale);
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
    public function crop($file, $ext, $w, $h = 0)
    {
        return $this->modify($file, $ext, $w, $h, true);
    }
}
