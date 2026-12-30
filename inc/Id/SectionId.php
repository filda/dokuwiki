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
     * @param string $title The headline title
     * @param string[]|bool $check Existing IDs, the new one is added. The ID is not checked when it is no array.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function fromTitle(string $title, mixed &$check): string
    {
        $clean = str_replace([':', '.'], '', cleanID($title));
        $id = ltrim($clean, '0123456789_-');
        if (empty($id)) {
            $id = 'section' . preg_replace('/[^0-9]+/', '', $clean); //keep numbers from headline
        }
        if (!is_array($check)) {
            return $id;
        }

        $suffix = 0;
        $candidate = $id;
        while (in_array($candidate, $check)) {
            $candidate = $id . ++$suffix;
        }
        $check[] = $candidate;
        return $candidate;
    }
}
