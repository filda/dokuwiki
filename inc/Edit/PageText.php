<?php

namespace dokuwiki\Edit;

/**
 * Cuts a page into sections and joins them
 */
class PageText
{
    /**
     * Returns the raw Wiki Text in three slices.
     *
     * The range parameter needs to have the form "from-to"
     * and gives the range of the section in bytes - no
     * UTF-8 awareness is needed.
     * The returned order is prefix, section and suffix.
     *
     * @param string $range in form "from-to"
     * @param string $id page id
     * @param string $rev optional, the revision timestamp
     * @return string[] with three slices
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function getSlices($range, $id, $rev = '')
    {
        $text = io_readWikiPage(wikiFN($id, $rev), $id, $rev);

        // Parse range
        [$from, $to] = sexplode('-', $range, 2);
        // Make range zero-based, use defaults if marker is missing
        $from = $from ? $from - 1 : (0);
        $to = $to ? $to - 1 : (strlen($text));

        $slices = [];
        $slices[0] = substr($text, 0, $from);
        $slices[1] = substr($text, $from, $to - $from);
        $slices[2] = substr($text, $to);
        return $slices;
    }

    /**
     * Joins wiki text slices
     *
     * function to join the text slices.
     * When the pretty parameter is set to true it adds additional empty
     * lines between sections if needed (used on saving).
     *
     * @param string $pre prefix
     * @param string $text text in the middle
     * @param string $suf suffix
     * @param bool $pretty add additional empty lines between sections
     * @return string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function join($pre, $text, $suf, $pretty = false)
    {
        if ($pretty) {
            if (
                $pre !== '' && !str_ends_with($pre, "\n") &&
                !str_starts_with($text, "\n")
            ) {
                $pre .= "\n";
            }
            if (
                $suf !== '' && !str_ends_with($text, "\n") &&
                !str_starts_with($suf, "\n")
            ) {
                $text .= "\n";
            }
        }

        return $pre . $text . $suf;
    }
}
