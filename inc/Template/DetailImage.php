<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\Event;
use dokuwiki\File\MediaFile;
use dokuwiki\Input\Input;

/**
 * Image on the detail page
 */
class DetailImage
{
    public function __construct(
        private readonly string $image,
        private readonly mixed $revision,
        private readonly string $cache,
        private readonly ImageMetadata $metadata
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $IMG, $REV, $INPUT;

        return new self((string)$IMG, $REV, $INPUT->str('cache'), ImageMetadata::fromRequest());
    }

    /**
     * Prints the image with a link to the full sized version
     *
     * Only allowed in: detail.php
     *
     * @triggers TPL_IMG_DISPLAY
     * @param int $maxwidth - maximal width of the image
     * @param int $maxheight - maximal height of the image
     * @param bool $link - link to the orginal size?
     * @param array $params - additional image attributes
     * @return bool Result of TPL_IMG_DISPLAY
     */
    public function show($maxwidth = 0, $maxheight = 0, $link = true, $params = null)
    {
        // rotation-aware bounding-box fit; matches the fit=1 src below (no upscaling); [0, 0] for SVG
        [$w, $h] = (new MediaFile($this->image, $this->revision))->getDisplayDimensions($maxwidth, $maxheight, true);

        //prepare URLs - fit=1 requests the no-upscale bounding-box resize from fetch.php
        $srcParams = ['cache' => $this->cache, 'rev' => $this->revision];
        if ($maxwidth) $srcParams['w'] = $maxwidth;
        if ($maxheight) $srcParams['h'] = $maxheight;
        if ($maxwidth || $maxheight) $srcParams['fit'] = 1;
        $url = ml($this->image, ['cache' => $this->cache, 'rev' => $this->revision], true, '&');
        $src = ml($this->image, $srcParams, true, '&');

        //prepare attributes
        $alt = $this->metadata->getTag('Simple.Title');
        if (is_null($params)) {
            $p = [];
        } else {
            $p = $params;
        }
        if ($w) $p['width'] = $w;
        if ($h) $p['height'] = $h;
        $p['class'] = 'img_detail';
        if ($alt) {
            $p['alt'] = $alt;
            $p['title'] = $alt;
        } else {
            $p['alt'] = '';
        }
        $p['src'] = $src;

        $data = ['url' => ($link ? $url : null), 'params' => $p];
        return Event::createAndTrigger('TPL_IMG_DISPLAY', $data, '_tpl_img_action', true);
    }

    /**
     * Default action for TPL_IMG_DISPLAY
     *
     * @param array $data
     * @return bool
     */
    public static function showTag($data)
    {
        global $lang;
        $p = buildAttributes($data['params']);

        if ($data['url']) echo '<a href="' . hsc($data['url']) . '" title="' . $lang['mediaview'] . '">';
        echo '<img ' . $p . '/>';
        if ($data['url']) echo '</a>';
        return true;
    }
}
