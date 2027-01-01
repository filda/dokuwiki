<?php

namespace dokuwiki\Template;

use dokuwiki\File\PageResolver;

/**
 * Links for the template
 */
class PageLinks
{
    /**
     * Print a link
     *
     * Just builds a link.
     *
     * @param string $url
     * @param string $name
     * @param string $more
     * @param bool $return if true return the link html, otherwise print
     * @return bool|string html of the link, or true if printed
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function showLink($url, $name, $more = '', $return = false)
    {
        $out = '<a href="' . $url . '" ';
        if ($more) $out .= ' ' . $more;
        $out .= ">$name</a>";
        if ($return) return $out;
        echo $out;
        return true;
    }

    /**
     * Prints a link to a WikiPage
     *
     * Wrapper around html_wikilink
     *
     * @param string $id page id
     * @param string|null $name the name of the link
     * @param bool $return
     * @return true|string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function showPage($id, $name = null, $return = false)
    {
        $out = '<bdi>' . html_wikilink($id, $name) . '</bdi>';
        if ($return) return $out;
        echo $out;
        return true;
    }

    /**
     * get the parent page
     *
     * Tries to find out which page is parent.
     * returns false if none is available
     *
     * @param string $id page id
     * @return false|string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getParent($id)
    {
        $resolver = new PageResolver('root');

        $parent = getNS($id) . ':';
        $parent = $resolver->resolveId($parent);
        if ($parent == $id) {
            $pos = strrpos(getNS($id), ':');
            $parent = substr($parent, 0, $pos) . ':';
            $parent = $resolver->resolveId($parent);
            if ($parent == $id) return false;
        }
        return $parent;
    }
}
