<?php

namespace dokuwiki\Ui;

/**
 * Links to the tabs of a page
 */
class Tabs
{
    /**
     * Prints HTML code for the given tab structure
     *
     * @param array  $tabs        tab structure
     * @param string $current_tab the current tab id
     * @return void
     */
    public static function show($tabs, $current_tab = null)
    {
        echo '<ul class="tabs">' . NL;

        foreach ($tabs as $id => $tab) {
            self::showTab($tab['href'], $tab['caption'], $id === $current_tab);
        }

        echo '</ul>' . NL;
    }

    /**
     * Prints a single tab
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     * @author Adrian Lang <mail@adrianlang.de>
     *
     * @param string $href - tab href
     * @param string $caption - tab caption
     * @param boolean $selected - is tab selected
     * @return void
     */
    public static function showTab($href, $caption, $selected = false)
    {
        $tab = '<li>';
        if ($selected) {
            $tab .= '<strong>';
        } else {
            $tab .= '<a href="' . hsc($href) . '">';
        }
        $tab .= hsc($caption)
             .  '</' . ($selected ? 'strong' : 'a') . '>'
             .  '</li>' . NL;
        echo $tab;
    }
}
