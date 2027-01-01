<?php

namespace dokuwiki\Ui;

use dokuwiki\Search\FulltextSearch;
use dokuwiki\Utf8\Clean;

/**
 * Marks the searched words in a page
 */
class Highlighter
{
    /**
     * Highlights searchqueries in HTML code
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Harry Fuecks <hfuecks@gmail.com>
     *
     * @param string $html
     * @param array|string $phrases
     * @return string html
     */
    public static function highlight($html, $phrases)
    {
        $FulltextSearch = new FulltextSearch();
        $phrases = (array) $phrases;
        $phrases = array_map(preg_quote_cb(...), $phrases);
        $phrases = array_map($FulltextSearch->snippetRePreprocess(...), $phrases);
        $phrases = array_filter($phrases);

        $regex = implode('|', $phrases);

        if ($regex === '') return $html;
        if (!Clean::isUtf8($regex)) return $html;

        return @preg_replace_callback("/((<[^>]*)|$regex)/ui", function ($match) {
            $hlight = unslash($match[0]);
            if (!isset($match[2])) {
                return '<span class="search_hit">' . $hlight . '</span>';
            }
            return $hlight;
        }, $html);
    }
}
