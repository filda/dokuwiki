<?php

namespace dokuwiki\Ui;

/**
 * Buttons for the actions of a page
 */
class Button
{
    public function __construct(private readonly int $rewrite)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((int)$conf['userewrite']);
    }

    /**
     * Just the back to top button (in its own form)
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @return string html
     */
    public static function getTop()
    {
        global $lang;

        return '<a class="nolink" href="#dokuwiki__top">'
            . '<button class="button" onclick="window.scrollTo(0, 0)" title="' . $lang['btn_top'] . '">'
            . $lang['btn_top']
            . '</button></a>';
    }

    /**
     * Displays a button (using its own form)
     * If tooltip exists, the access key tooltip is replaced.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string         $name
     * @param string         $id
     * @param string         $akey   access key
     * @param string[]       $params key-value pairs added as hidden inputs
     * @param string         $method
     * @param string         $tooltip
     * @param bool|string    $label  label text, false: lookup btn_$name in localization
     * @param string         $svg (optional) svg code, inserted into the button
     * @return string
     */
    public function get($name, $id, $akey, $params, $method = 'get', $tooltip = '', $label = false, $svg = null)
    {
        global $lang;

        if (!$label)
            $label = $lang['btn_' . $name];

        //filter id (without urlencoding)
        $id = idfilter($id, false);

        //make nice URLs even for buttons
        if ($this->rewrite == 2) {
            $script = DOKU_BASE . DOKU_SCRIPT . '/' . $id;
        } elseif ($this->rewrite) {
            $script = DOKU_BASE . $id;
        } else {
            $script = DOKU_BASE . DOKU_SCRIPT;
            $params['id'] = $id;
        }

        $html = '<form class="button btn_' . $name . '" method="' . $method . '" action="' . $script . '"><div class="no">';

        if (is_array($params)) {
            foreach ($params as $key => $val) {
                $html .= '<input type="hidden" name="' . $key . '" value="' . hsc($val) . '" />';
            }
        }

        $tip = empty($tooltip) ? hsc($label) : hsc($tooltip);

        $html .= '<button type="submit" ';
        if ($akey) {
            $tip  .= ' [' . strtoupper($akey) . ']';
            $html .= 'accesskey="' . $akey . '" ';
        }
        $html .= 'title="' . $tip . '">';
        if ($svg) {
            $html .= '<span>' . hsc($label) . '</span>' . inlineSVG($svg);
        } else {
            $html .= hsc($label);
        }
        $html .= '</button>';
        $html .= '</div></form>';

        return $html;
    }
}
