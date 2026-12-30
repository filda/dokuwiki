<?php

namespace dokuwiki\Id;

/**
 * Creates the IDs of headlines
 */
class SectionId
{
    /**
     * Creates a XHTML valid linkid from a given headline title
     *
     * @param string  $title   The headline title
     * @param array|bool   $check   Existing IDs
     * @return string the title
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function fromTitle($title, &$check)
    {
        $title = str_replace([':', '.'], '', IdCleaner::clean($title));
        $new = ltrim($title, '0123456789_-');
        if (empty($new)) {
            $title = 'section' . preg_replace('/[^0-9]+/', '', $title); //keep numbers from headline
        } else {
            $title = $new;
        }

        if (is_array($check)) {
            $suffix = 0;
            $candidateTitle = $title;
            while (in_array($candidateTitle, $check)) {
                $candidateTitle = $title . ++$suffix;
            }
            $check [] = $candidateTitle;
            return $candidateTitle;
        }
        return $title;
    }
}
