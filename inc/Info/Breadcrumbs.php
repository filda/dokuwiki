<?php

namespace dokuwiki\Info;

use dokuwiki\Session;

/**
 * Trace of the recently visited pages
 */
class Breadcrumbs
{
    public function __construct(
        private readonly string $page,
        private readonly mixed $action,
        private readonly int $permission,
        private readonly int $limit
    ) {
    }

    public static function fromRequest(): self
    {
        global $ID, $ACT, $conf, $INFO;

        return new self((string)$ID, $ACT, (int)($INFO['perm'] ?? AUTH_NONE), (int)$conf['breadcrumbs']);
    }

    /**
     * This builds the breadcrumb trail and returns it as array
     *
     * @return string[] with the data: array(pageid=>name, ... )
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public function get()
    {

        //first visit?
        $crumbs = Session::getInstance()->get('bc', []);
        //we only save on show and existing visible readable wiki documents
        $file = wikiFN($this->page);
        if (
            $this->action != 'show' || $this->permission < AUTH_READ ||
            isHiddenPage($this->page) || !file_exists($file)
        ) {
            return $crumbs;
        }

        // page names
        $name = noNSorNS($this->page);
        if (useHeading('navigation')) {
            // get page title
            $title = p_get_first_heading($this->page, METADATA_RENDER_USING_SIMPLE_CACHE);
            if ($title) {
                $name = $title;
            }
        }

        //remove ID from array
        if (isset($crumbs[$this->page])) {
            unset($crumbs[$this->page]);
        }

        //add to array
        $crumbs[$this->page] = $name;
        //reduce size
        while (count($crumbs) > $this->limit) {
            array_shift($crumbs);
        }
        //save to session
        Session::getInstance()->set('bc', $crumbs);
        return $crumbs;
    }
}
