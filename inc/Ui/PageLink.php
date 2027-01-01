<?php

namespace dokuwiki\Ui;

use Doku_Renderer_xhtml;

/**
 * Link to a page of the wiki
 */
class PageLink
{
    /**
     * Convenience function to quickly build a wikilink
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @param string  $id      id of the target page
     * @param string  $name    the name of the link, i.e. the text that is displayed
     * @param string|array  $search  search string(s) that shall be highlighted in the target page
     * @return string the HTML code of the link
     */
    public static function get($id, $name = null, $search = '')
    {
        /** @var Doku_Renderer_xhtml $xhtml_renderer */
        static $xhtml_renderer = null;
        if (is_null($xhtml_renderer)) {
            $xhtml_renderer = p_get_renderer('xhtml');
        }

        return $xhtml_renderer->internallink($id, $name, $search, true, 'navigation');
    }
}
