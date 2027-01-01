<?php

namespace dokuwiki\Ui;

/**
 * Table of contents of a page
 */
class TableOfContents
{
    /**
     * Return the TOC rendered to XHTML
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param array $toc
     * @return string html
     */
    public static function get($toc)
    {
        if ($toc === []) return '';
        global $lang;
        $out  = '<!-- TOC START -->' . DOKU_LF;
        $out .= '<div id="dw__toc" class="dw__toc">' . DOKU_LF;
        $out .= '<h3 class="toggle">';
        $out .= $lang['toc'];
        $out .= '</h3>' . DOKU_LF;
        $out .= '<div>' . DOKU_LF;
        $out .= ItemList::build($toc, 'toc', 'html_list_toc', null, true);
        $out .= '</div>' . DOKU_LF . '</div>' . DOKU_LF;
        $out .= '<!-- TOC END -->' . DOKU_LF;
        return $out;
    }

    /**
     * Callback for html_buildlist
     *
     * @param array $item
     * @return string html
     */
    public static function getLink($item)
    {
        if (isset($item['hid'])) {
            $link = '#' . $item['hid'];
        } else {
            $link = $item['link'];
        }

        return '<a href="' . $link . '">' . hsc($item['title']) . '</a>';
    }

    /**
     * Helper function to build TOC items
     *
     * Returns an array ready to be added to a TOC array
     *
     * @param string $link  - where to link (if $hash set to '#' it's a local anchor)
     * @param string $text  - what to display in the TOC
     * @param int    $level - nesting level
     * @param string $hash  - is prepended to the given $link, set blank if you want full links
     * @return array the toc item
     */
    public static function createItem($link, $text, $level, $hash = '#')
    {
        return  [
            'link'  => $hash . $link,
            'title' => $text,
            'type'  => 'ul',
            'level' => $level
        ];
    }
}
