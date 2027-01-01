<?php

namespace dokuwiki\Template;

use dokuwiki\File\PageResolver;

/**
 * Links to the visited pages and to the namespaces above the page
 */
class Navigation
{
    public function __construct(
        private readonly bool $trace,
        private readonly bool $hierarchy,
        private readonly string $startPage,
        private readonly string $page
    ) {
    }

    public static function fromRequest(): self
    {
        global $conf, $ID;

        return new self(
            (bool)$conf['breadcrumbs'],
            (bool)$conf['youarehere'],
            $conf['start'],
            (string)$ID
        );
    }

    /**
     * Print the breadcrumbs trace
     *
     * @param string $sep Separator between entries
     * @param bool $return return or print
     * @return bool|string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function showTrace($sep = null, $return = false)
    {
        global $lang;

        //check if enabled
        if (!$this->trace) return false;

        //set default
        if (is_null($sep)) $sep = '•';

        $out = '';

        $crumbs = breadcrumbs(); //setup crumb trace

        $crumbs_sep = ' <span class="bcsep">' . $sep . '</span> ';

        //render crumbs, highlight the last one
        $out .= '<span class="bchead">' . $lang['breadcrumb'] . '</span>';
        $last = count($crumbs);
        $i = 0;
        foreach ($crumbs as $id => $name) {
            $i++;
            $out .= $crumbs_sep;
            if ($i == $last) $out .= '<span class="curid">';
            $out .= '<bdi>' . PageLinks::showLink(wl($id), hsc($name), 'class="breadcrumbs" title="' . $id . '"', true) . '</bdi>';
            if ($i == $last) $out .= '</span>';
        }
        if ($return) return $out;
        echo $out;
        return (bool)$out;
    }

    /**
     * Hierarchical breadcrumbs
     *
     * This code was suggested as replacement for the usual breadcrumbs.
     * It only makes sense with a deep site structure.
     *
     * @param string $sep Separator between entries
     * @param bool $return return or print
     * @return bool|string
     *
     * @todo   May behave strangely in RTL languages
     * @author <fredrik@averpil.com>
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Nigel McNie <oracle.shinoda@gmail.com>
     * @author Sean Coates <sean@caedmon.net>
     */
    public function showHierarchy($sep = null, $return = false)
    {
        global $lang;

        // check if enabled
        if (!$this->hierarchy) return false;

        //set default
        if (is_null($sep)) $sep = ' » ';

        $out = '';

        $parts = explode(':', $this->page);
        $count = count($parts);

        $out .= '<span class="bchead">' . $lang['youarehere'] . ' </span>';

        // always print the startpage
        $out .= '<span class="home">' . PageLinks::showPage(':' . $this->startPage, null, true) . '</span>';

        // print intermediate namespace links
        $part = '';
        for ($i = 0; $i < $count - 1; $i++) {
            $part .= $parts[$i] . ':';
            $page = $part;
            if ($page == $this->startPage) continue; // Skip startpage

            // output
            $out .= $sep . PageLinks::showPage($page, null, true);
        }

        // print current page, skipping start page, skipping for namespace index
        if (isset($page)) {
            $page = (new PageResolver('root'))->resolveId($page);
            if ($page == $part . $parts[$i]) {
                if ($return) return $out;
                echo $out;
                return true;
            }
        }
        $page = $part . $parts[$i];
        if ($page == $this->startPage) {
            if ($return) return $out;
            echo $out;
            return true;
        }
        $out .= $sep;
        $out .= PageLinks::showPage($page, null, true);
        if ($return) return $out;
        echo $out;
        return (bool)$out;
    }
}
