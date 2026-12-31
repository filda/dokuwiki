<?php

/**
 * HTML output functions
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Search\FulltextSearch;
use dokuwiki\Ui\Index;
use dokuwiki\Utf8\Clean;

if (!defined('SEC_EDIT_PATTERN')) {
    define('SEC_EDIT_PATTERN', '#<!-- EDIT({.*?}) -->#');
}


/**
 * Convenience function to quickly build a wikilink
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @param string  $id      id of the target page
 * @param string  $name    the name of the link, i.e. the text that is displayed
 * @param string|array  $search  search string(s) that shall be highlighted in the target page
 * @return string the HTML code of the link
 */
function html_wikilink($id, $name = null, $search = '')
{
    /** @var Doku_Renderer_xhtml $xhtml_renderer */
    static $xhtml_renderer = null;
    if (is_null($xhtml_renderer)) {
        $xhtml_renderer = p_get_renderer('xhtml');
    }

    return $xhtml_renderer->internallink($id, $name, $search, true, 'navigation');
}

/**
 * inserts section edit buttons if wanted or removes the markers
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $text
 * @param bool   $show show section edit buttons?
 * @return string
 */
function html_secedit($text, $show = true)
{
    global $INFO;

    if ((isset($INFO) && !$INFO['writable']) || !$show || (isset($INFO) && $INFO['rev'])) {
        return preg_replace(SEC_EDIT_PATTERN, '', $text);
    }

    return preg_replace_callback(
        SEC_EDIT_PATTERN,
        html_secedit_button(...),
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
function html_secedit_button($matches)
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
function html_secedit_get_button($data)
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
    $html .= html_btn('secedit', $ID, '', $params, 'post', $name);
    $html .= '</div>';
    return $html;
}

/**
 * Just the back to top button (in its own form)
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @return string html
 */
function html_topbtn()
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
function html_btn($name, $id, $akey, $params, $method = 'get', $tooltip = '', $label = false, $svg = null)
{
    global $conf;
    global $lang;

    if (!$label)
        $label = $lang['btn_' . $name];

    //filter id (without urlencoding)
    $id = idfilter($id, false);

    //make nice URLs even for buttons
    if ($conf['userewrite'] == 2) {
        $script = DOKU_BASE . DOKU_SCRIPT . '/' . $id;
    } elseif ($conf['userewrite']) {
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
function html_hilight($html, $phrases)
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

/**
 * Index tree item formatter for html_buildlist()
 *
 * User function for html_buildlist()
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param array $item
 * @return string
 * @deprecated 2020-07-18
 */
function html_list_index($item)
{
    dbg_deprecated(Index::class . '::formatListItem()');
    return (new Index())->formatListItem($item);
}

/**
 * Default list item formatter for html_buildlist()
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param array $item
 * @return string html
 * @deprecated 2020-07-18
 */
function html_li_default($item)
{
    return '<li class="level' . $item['level'] . '">';
}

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
function html_buildlist($data, $class, $func, $lifunc = null, $forcewrapper = false)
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

/**
 * Prints the global message array
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function html_msgarea()
{
    global $MSG, $MSG_shown;
    /** @var array $MSG */
    // store if the global $MSG has already been shown and thus HTML output has been started
    $MSG_shown = true;

    if (!isset($MSG)) return;

    $shown = [];
    foreach ($MSG as $msg) {
        $hash = md5($msg['msg']);
        if (isset($shown[$hash])) continue; // skip double messages
        if (info_msg_allowed($msg)) {
            echo '<div class="' . $msg['lvl'] . '">';
            echo $msg['msg'];
            echo '</div>';
        }
        $shown[$hash] = 1;
    }

    unset($GLOBALS['MSG']);
}

/**
 * prints some debug info
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function html_debug()
{
    global $conf;
    global $lang;
    /** @var AuthPlugin $auth */
    global $auth;
    global $INFO;

    //remove sensitive data
    $cnf = $conf;
    debug_guard($cnf);
    $nfo = $INFO;
    debug_guard($nfo);
    $ses = $_SESSION;
    debug_guard($ses);

    echo '<html><body>';

    echo '<p>When reporting bugs please send all the following ';
    echo 'output as a mail to andi@splitbrain.org ';
    echo 'The best way to do this is to save this page in your browser</p>';

    echo '<b>$INFO:</b><pre>';
    echo hsc(print_r($nfo, true));
    echo '</pre>';

    echo '<b>$_SERVER:</b><pre>';
    echo hsc(print_r($_SERVER, true));
    echo '</pre>';

    echo '<b>$conf:</b><pre>';
    echo hsc(print_r($cnf, true));
    echo '</pre>';

    echo '<b>DOKU_BASE:</b><pre>';
    echo hsc(DOKU_BASE);
    echo '</pre>';

    echo '<b>abs DOKU_BASE:</b><pre>';
    echo hsc(DOKU_URL);
    echo '</pre>';

    echo '<b>rel DOKU_BASE:</b><pre>';
    echo hsc(dirname($_SERVER['PHP_SELF']) . '/');
    echo '</pre>';

    echo '<b>PHP Version:</b><pre>';
    echo phpversion();
    echo '</pre>';

    echo '<b>locale:</b><pre>';
    echo setlocale(LC_ALL, 0);
    echo '</pre>';

    echo '<b>encoding:</b><pre>';
    echo $lang['encoding'];
    echo '</pre>';

    if ($auth instanceof AuthPlugin) {
        echo '<b>Auth backend capabilities:</b><pre>';
        foreach ($auth->getCapabilities() as $cando) {
            echo '   ' . str_pad($cando, 16) . ' => ' . (int)$auth->canDo($cando) . DOKU_LF;
        }
        echo '</pre>';
    }

    echo '<b>$_SESSION:</b><pre>';
    echo hsc(print_r($ses, true));
    echo '</pre>';

    echo '<b>Environment:</b><pre>';
    echo hsc(print_r($_ENV, true));
    echo '</pre>';

    echo '<b>PHP settings:</b><pre>';
    $inis = ini_get_all();
    echo hsc(print_r($inis, true));
    echo '</pre>';

    if (function_exists('apache_get_version')) {
        $apache = [];
        $apache['version'] = apache_get_version();

        if (function_exists('apache_get_modules')) {
            $apache['modules'] = apache_get_modules();
        }
        echo '<b>Apache</b><pre>';
        echo hsc(print_r($apache, true));
        echo '</pre>';
    }

    echo '</body></html>';
}

/**
 * Return the TOC rendered to XHTML
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param array $toc
 * @return string html
 */
function html_TOC($toc)
{
    if ($toc === []) return '';
    global $lang;
    $out  = '<!-- TOC START -->' . DOKU_LF;
    $out .= '<div id="dw__toc" class="dw__toc">' . DOKU_LF;
    $out .= '<h3 class="toggle">';
    $out .= $lang['toc'];
    $out .= '</h3>' . DOKU_LF;
    $out .= '<div>' . DOKU_LF;
    $out .= html_buildlist($toc, 'toc', 'html_list_toc', null, true);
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
function html_list_toc($item)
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
function html_mktocitem($link, $text, $level, $hash = '#')
{
    return  [
        'link'  => $hash . $link,
        'title' => $text,
        'type'  => 'ul',
        'level' => $level
    ];
}

/**
 * Prints HTML code for the given tab structure
 *
 * @param array  $tabs        tab structure
 * @param string $current_tab the current tab id
 * @return void
 */
function html_tabs($tabs, $current_tab = null)
{
    echo '<ul class="tabs">' . NL;

    foreach ($tabs as $id => $tab) {
        html_tab($tab['href'], $tab['caption'], $id === $current_tab);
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

function html_tab($href, $caption, $selected = false)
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

/**
 * Display size change
 *
 * @param int $sizechange - size of change in Bytes
 * @param Doku_Form $form - (optional) form to add elements to
 * @return void|string
 */
function html_sizechange($sizechange, $form = null)
{
    if (isset($sizechange)) {
        $class = 'sizechange';
        $value = filesize_h(abs($sizechange));
        if ($sizechange > 0) {
            $class .= ' positive';
            $value = '+' . $value;
        } elseif ($sizechange < 0) {
            $class .= ' negative';
            $value = '-' . $value;
        } else {
            $value = '±' . $value;
        }
        if (!isset($form)) {
            return '<span class="' . $class . '">' . $value . '</span>';
        }
        // Doku_Form
        $form->addElement(form_makeOpenTag('span', ['class' => $class]));
        $form->addElement($value);
        $form->addElement(form_makeCloseTag('span'));
    }
}
