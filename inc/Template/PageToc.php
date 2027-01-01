<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\Event;

/**
 * Table of contents of the current page
 */
class PageToc
{
    public function __construct(
        private readonly string $page,
        private readonly string $action,
        private readonly mixed $revision,
        private readonly bool $exists,
        private readonly int $minHeads
    ) {
    }

    public static function fromRequest(): self
    {
        global $ACT, $ID, $REV, $INFO, $conf;

        return new self(
            (string)$ID,
            (string)$ACT,
            $REV,
            !empty($INFO['exists']),
            (int)$conf['tocminheads']
        );
    }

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
    public function show($return = false)
    {
        global $TOC;
        $toc = [];

        if (is_array($TOC)) {
            // if a TOC was prepared in global scope, always use it
            $toc = $TOC;
        } elseif (
            ($this->action == 'show' || str_starts_with($this->action, 'export')) &&
            !$this->revision && $this->exists
        ) {
            // get TOC from metadata, render if neccessary
            $meta = p_get_metadata($this->page, '', METADATA_RENDER_USING_CACHE);
            $tocok = $meta['internal']['toc'] ?? true;
            $toc = $meta['description']['tableofcontents'] ?? null;
            if (!$tocok || !is_array($toc) || !$this->minHeads || count($toc) < $this->minHeads) {
                $toc = [];
            }
        } elseif ($this->action == 'admin') {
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
