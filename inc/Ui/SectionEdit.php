<?php

namespace dokuwiki\Ui;

use JsonException;
use dokuwiki\Extension\Event;

/**
 * Buttons that edit a single section of the page
 */
class SectionEdit
{
    /**
     * inserts section edit buttons if wanted or removes the markers
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $text
     * @param bool   $show show section edit buttons?
     * @return string
     */
    public static function addButtons($text, $show = true)
    {
        global $INFO;

        if ((isset($INFO) && !$INFO['writable']) || !$show || (isset($INFO) && $INFO['rev'])) {
            return preg_replace(SEC_EDIT_PATTERN, '', $text);
        }

        return preg_replace_callback(
            SEC_EDIT_PATTERN,
            self::createButton(...),
            $text
        );
    }

    /**
     * prepares section edit button data for event triggering
     * used as a callback in html_secedit
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param array $matches matches with regexp
     * @return string
     * @triggers HTML_SECEDIT_BUTTON
     */
    public static function createButton($matches)
    {
        $json = htmlspecialchars_decode($matches[1], ENT_QUOTES);

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '';
        }
        $data['target'] = strtolower($data['target']);
        $data['hid'] = strtolower($data['hid'] ?? '');

        return Event::createAndTrigger(
            'HTML_SECEDIT_BUTTON',
            $data,
            'html_secedit_get_button'
        );
    }

    /**
     * prints a section editing button
     * used as default action form HTML_SECEDIT_BUTTON
     *
     * @author Adrian Lang <lang@cosmocode.de>
     *
     * @param array $data name, section id and target
     * @return string html
     */
    public static function getButton($data)
    {
        global $ID;
        global $INFO;

        if (!isset($data['name']) || $data['name'] === '') return '';

        $name = $data['name'];
        unset($data['name']);

        $secid = $data['secid'];
        unset($data['secid']);

        $params = array_merge(
            ['do'  => 'edit', 'rev' => $INFO['lastmod'], 'summary' => '[' . $name . '] '],
            $data
        );

        $html = '<div class="secedit editbutton_' . $data['target'] . ' editbutton_' . $secid . '">';
        $html .= Button::get('secedit', $ID, '', $params, 'post', $name);
        $html .= '</div>';
        return $html;
    }
}
