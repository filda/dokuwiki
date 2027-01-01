<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\Event;

/**
 * Table of contents of the current page
 */
class PageToc
{
    /**
     * Places the TOC where the function is called
     *
     * If you use this you most probably want to call tpl_content with
     * a false argument
     *
     * @param bool $return Should the TOC be returned instead to be printed?
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function show($return = false)
    {
        global $TOC;
        global $ACT;
        global $ID;
        global $REV;
        global $INFO;
        global $conf;
        $toc = [];

        if (is_array($TOC)) {
            // if a TOC was prepared in global scope, always use it
            $toc = $TOC;
        } elseif (($ACT == 'show' || str_starts_with($ACT, 'export')) && !$REV && $INFO['exists']) {
            // get TOC from metadata, render if neccessary
            $meta = p_get_metadata($ID, '', METADATA_RENDER_USING_CACHE);
            $tocok = $meta['internal']['toc'] ?? true;
            $toc = $meta['description']['tableofcontents'] ?? null;
            if (!$tocok || !is_array($toc) || !$conf['tocminheads'] || count($toc) < $conf['tocminheads']) {
                $toc = [];
            }
        } elseif ($ACT == 'admin') {
            // try to load admin plugin TOC
            /** @var AdminPlugin $plugin */
            if ($plugin = plugin_getRequestAdminPlugin()) {
                $toc = $plugin->getTOC();
                $TOC = $toc; // avoid later rebuild
            }
        }

        Event::createAndTrigger('TPL_TOC_RENDER', $toc, null, false);
        $html = html_TOC($toc);
        if ($return) return $html;
        echo $html;
        return '';
    }
}
