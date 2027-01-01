<?php

namespace dokuwiki\Ui;

/**
 * Nested lists, for example the index or the table of contents
 */
class ItemList
{
    /**
     * Build an unordered list
     *
     * Build an unordered list from the given $data array
     * Each item in the array has to have a 'level' property
     * the item itself gets printed by the given $func user
     * function. The second and optional function is used to
     * print the <li> tag. Both user function need to accept
     * a single item.
     *
     * Both user functions can be given as array to point to
     * a member of an object.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param array    $data  array with item arrays
     * @param string   $class class of ul wrapper
     * @param callable $func  callback to print an list item
     * @param callable $lifunc (optional) callback to the opening li tag
     * @param bool     $forcewrapper (optional) Trigger building a wrapper ul if the first level is
     *                               0 (we have a root object) or 1 (just the root content)
     * @return string html of an unordered list
     */
    public static function build($data, $class, $func, $lifunc = null, $forcewrapper = false)
    {
        if ($data === []) {
            return '';
        }

        $firstElement = reset($data);
        $start_level = $firstElement['level'];
        $level = $start_level;
        $html  = '';
        $open  = 0;

        // set callback function to build the <li> tag, formerly defined as html_li_default()
        if (!is_callable($lifunc)) {
            $lifunc = static fn($item) => '<li class="level' . $item['level'] . '">';
        }

        foreach ($data as $item) {
            if ($item['level'] > $level) {
                //open new list
                for ($i = 0; $i < ($item['level'] - $level); $i++) {
                    if ($i) $html .= '<li class="clear">';
                    $html .= "\n" . '<ul class="' . $class . '">' . "\n";
                    $open++;
                }
                $level = $item['level'];
            } elseif ($item['level'] < $level) {
                //close last item
                $html .= '</li>' . "\n";
                while ($level > $item['level'] && $open > 0) {
                    //close higher lists
                    $html .= '</ul>' . "\n" . '</li>' . "\n";
                    $level--;
                    $open--;
                }
            } elseif ($html !== '') {
                //close previous item
                $html .= '</li>' . "\n";
            }

            //print item
            $html .= call_user_func($lifunc, $item);
            $html .= '<div class="li">';

            $html .= call_user_func($func, $item);
            $html .= '</div>';
        }

        //close remaining items and lists
        $html .= '</li>' . "\n";
        while ($open-- > 0) {
            $html .= '</ul></li>' . "\n";
        }

        if ($forcewrapper || $start_level < 2) {
            // Trigger building a wrapper ul if the first level is
            // 0 (we have a root object) or 1 (just the root content)
            return "\n" . '<ul class="' . $class . '">' . "\n" . $html . '</ul>' . "\n";
        }

        return $html;
    }
}
