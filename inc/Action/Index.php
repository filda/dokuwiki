<?php

namespace dokuwiki\Action;

use dokuwiki\Ui;

/**
 * Class Index
 *
 * Show the human readable sitemap. Do not confuse with the XML sitemap of the plugin xmlsitemap
 *
 * @package dokuwiki\Action
 */
class Index extends AbstractAction
{
    /** @inheritdoc */
    public function minimumPermission()
    {
        return AUTH_NONE;
    }

    /** @inheritdoc */
    public function tplContent()
    {
        global $IDX;
        (new Ui\Index($IDX))->show();
    }
}
