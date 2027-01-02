<?php

/**
 * DokuWiki template functions
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Extension\Event;
use dokuwiki\Menu\Item\AbstractItem;
use dokuwiki\Template\AdminContent;
use dokuwiki\Template\CssClasses;
use dokuwiki\Template\DetailImage;
use dokuwiki\Template\HeadTags;
use dokuwiki\Template\ImageMetadata;
use dokuwiki\Template\LicenseNotice;
use dokuwiki\Template\MediaDetailPanel;
use dokuwiki\Template\MediaFilePanel;
use dokuwiki\Template\MediaPage;
use dokuwiki\Template\MediaPopup;
use dokuwiki\Template\Navigation;
use dokuwiki\Template\PageContent;
use dokuwiki\Template\PageDetails;
use dokuwiki\Template\PageHead;
use dokuwiki\Template\PageLinks;
use dokuwiki\Template\PageTitle;
use dokuwiki\Template\PageToc;
use dokuwiki\Template\SearchForm;
use dokuwiki\Template\TemplateConfig;
use dokuwiki\Template\TemplateLanguage;
use dokuwiki\Template\TemplatePaths;
use dokuwiki\Template\TemplateResources;

/**
 * Access a template file
 *
 * Returns the path to the given file inside the current template, uses
 * default template if the custom version doesn't exist.
 *
 * @param string $file
 * @return string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function template($file)
{
    return TemplatePaths::fromConfig()->getFile($file);
}

/**
 * Convenience function to access template dir from local FS
 *
 * This replaces the deprecated DOKU_TPLINC constant
 *
 * @param string $tpl The template to use, default to current one
 * @return string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_incdir($tpl = '')
{
    return TemplatePaths::fromConfig()->getDirectory($tpl);
}

/**
 * Convenience function to access template dir from web
 *
 * This replaces the deprecated DOKU_TPL constant
 *
 * @param string $tpl The template to use, default to current one
 * @return string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_basedir($tpl = '')
{
    return TemplatePaths::fromConfig()->getUrl($tpl);
}

/**
 * Print the content
 *
 * This function is used for printing all the usual content
 * (defined by the global $ACT var) by calling the appropriate
 * outputfunction(s) from html.php
 *
 * Everything that doesn't use the main template file isn't
 * handled by this function. ACL stuff is not done here either.
 *
 * @param bool $prependTOC should the TOC be displayed here?
 * @return bool true if any output
 *
 * @triggers TPL_ACT_RENDER
 * @triggers TPL_CONTENT_DISPLAY
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_content($prependTOC = true)
{
    return PageContent::show($prependTOC);
}

/**
 * Default Action of TPL_ACT_RENDER
 *
 * @return bool
 */
function tpl_content_core()
{
    return PageContent::showAction();
}

/**
 * Places the TOC where the function is called
 *
 * If you use this you most probably want to call tpl_content with
 * a false argument
 *
 * @param bool $return Should the TOC be returned instead to be printed?
 * @return string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_toc($return = false)
{
    return PageToc::fromRequest()->show($return);
}

/**
 * Handle the admin page contents
 *
 * @return bool
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_admin()
{
    return AdminContent::fromRequest()->show();
}

/**
 * Print the correct HTML meta headers
 *
 * This has to go into the head section of your template.
 *
 * @param bool $alt Should feeds and alternative format links be added?
 * @return bool
 * @throws JsonException
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @triggers TPL_METAHEADER_OUTPUT
 */
function tpl_metaheaders($alt = true)
{
    return PageHead::fromRequest()->show($alt);
}

/**
 * prints the array build by tpl_metaheaders
 *
 * $data is an array of different header tags. Each tag can have multiple
 * instances. Attributes are given as key value pairs. Values will be HTML
 * encoded automatically so they should be provided as is in the $data array.
 *
 * For tags having a body attribute specify the body data in the special
 * attribute '_data'. This field will NOT BE ESCAPED automatically.
 *
 * Inline scripts will use any nonce provided in the environment variable 'NONCE'.
 *
 * @param array $data
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function _tpl_metaheaders_action($data)
{
    HeadTags::show($data);
}

/**
 * Output the given script as inline script tag
 *
 * This function will add the nonce attribute if a nonce is available.
 *
 * The script is NOT automatically escaped!
 *
 * @param string $script
 * @param bool $return Return or print directly?
 * @return string|void
 */
function tpl_inlineScript($script, $return = false)
{
    return HeadTags::showScript($script, $return);
}

/**
 * Print a link
 *
 * Just builds a link.
 *
 * @param string $url
 * @param string $name
 * @param string $more
 * @param bool $return if true return the link html, otherwise print
 * @return bool|string html of the link, or true if printed
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_link($url, $name, $more = '', $return = false)
{
    return PageLinks::showLink($url, $name, $more, $return);
}

/**
 * Prints a link to a WikiPage
 *
 * Wrapper around html_wikilink
 *
 * @param string $id page id
 * @param string|null $name the name of the link
 * @param bool $return
 * @return true|string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_pagelink($id, $name = null, $return = false)
{
    return PageLinks::showPage($id, $name, $return);
}

/**
 * get the parent page
 *
 * Tries to find out which page is parent.
 * returns false if none is available
 *
 * @param string $id page id
 * @return false|string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_getparent($id)
{
    return PageLinks::getParent($id);
}

/**
 * Print one of the buttons
 *
 * @param string $type
 * @param bool $return
 * @return bool|string html, or false if no data, true if printed
 * @see    tpl_get_action
 *
 * @author Adrian Lang <mail@adrianlang.de>
 * @deprecated 2017-09-01 see devel:menus
 */
function tpl_button($type, $return = false)
{
    dbg_deprecated('see devel:menus');
    $data = tpl_get_action($type);
    if ($data === false) {
        return false;
    }
    if (!is_array($data)) {
        $out = sprintf($data, 'button');
    } else {
        /**
         * @var string $accesskey
         * @var string $id
         * @var string $method
         * @var array $params
         */
        extract($data);
        if ($id === '#dokuwiki__top') {
            $out = html_topbtn();
        } else {
            $out = html_btn($type, $id, $accesskey, $params, $method);
        }
    }
    if ($return) return $out;
    echo $out;
    return true;
}

/**
 * Like the action buttons but links
 *
 * @param string $type action command
 * @param string $pre prefix of link
 * @param string $suf suffix of link
 * @param string $inner innerHML of link
 * @param bool $return if true it returns html, otherwise prints
 * @return bool|string html or false if no data, true if printed
 *
 * @see    tpl_get_action
 * @author Adrian Lang <mail@adrianlang.de>
 * @deprecated 2017-09-01 see devel:menus
 */
function tpl_actionlink($type, $pre = '', $suf = '', $inner = '', $return = false)
{
    dbg_deprecated('see devel:menus');
    global $lang;
    $data = tpl_get_action($type);
    if ($data === false) {
        return false;
    }
    if (!is_array($data)) {
        $out = sprintf($data, 'link');
    } else {
        /**
         * @var string $accesskey
         * @var string $id
         * @var string $method
         * @var bool $nofollow
         * @var array $params
         * @var string $replacement
         */
        extract($data);
        if (str_starts_with($id, '#')) {
            $linktarget = $id;
        } else {
            $linktarget = wl($id, $params);
        }
        $caption = $lang['btn_' . $type];
        if (strpos($caption, '%s')) {
            $caption = sprintf($caption, $replacement);
        }
        $akey = '';
        $addTitle = '';
        if ($accesskey) {
            $akey = 'accesskey="' . $accesskey . '" ';
            $addTitle = ' [' . strtoupper($accesskey) . ']';
        }
        $rel = $nofollow ? 'rel="nofollow" ' : '';
        $out = tpl_link(
            $linktarget,
            $pre . ($inner ?: $caption) . $suf,
            'class="action ' . $type . '" ' .
            $akey . $rel .
            'title="' . hsc($caption) . $addTitle . '"',
            true
        );
    }
    if ($return) return $out;
    echo $out;
    return true;
}

/**
 * Check the actions and get data for buttons and links
 *
 * @param string $type
 * @return array|bool|string
 *
 * @author Adrian Lang <mail@adrianlang.de>
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Matthias Grimm <matthiasgrimm@users.sourceforge.net>
 * @deprecated 2017-09-01 see devel:menus
 */
function tpl_get_action($type)
{
    dbg_deprecated('see devel:menus');
    if ($type == 'history') $type = 'revisions';
    if ($type == 'subscription') $type = 'subscribe';
    if ($type == 'img_backto') $type = 'imgBackto';

    $class = '\\dokuwiki\\Menu\\Item\\' . ucfirst($type);
    if (class_exists($class)) {
        try {
            /** @var AbstractItem $item */
            $item = new $class();
            $data = $item->getLegacyData();
            $unknown = false;
        } catch (RuntimeException) {
            return false;
        }
    } else {
        global $ID;
        $data = [
            'accesskey' => null,
            'type' => $type,
            'id' => $ID,
            'method' => 'get',
            'params' => ['do' => $type],
            'nofollow' => true,
            'replacement' => ''
        ];
        $unknown = true;
    }

    $evt = new Event('TPL_ACTION_GET', $data);
    if ($evt->advise_before()) {
        //handle unknown types
        if ($unknown) {
            $data = '[unknown %s type]';
        }
    }
    $evt->advise_after();
    unset($evt);

    return $data;
}

/**
 * Wrapper around tpl_button() and tpl_actionlink()
 *
 * @param string $type action command
 * @param bool $link link or form button?
 * @param string|bool $wrapper HTML element wrapper
 * @param bool $return return or print
 * @param string $pre prefix for links
 * @param string $suf suffix for links
 * @param string $inner inner HTML for links
 * @return bool|string
 *
 * @author Anika Henke <anika@selfthinker.org>
 * @deprecated 2017-09-01 see devel:menus
 */
function tpl_action($type, $link = false, $wrapper = false, $return = false, $pre = '', $suf = '', $inner = '')
{
    dbg_deprecated('see devel:menus');
    $out = '';
    if ($link) {
        $out .= tpl_actionlink($type, $pre, $suf, $inner, true);
    } else {
        $out .= tpl_button($type, true);
    }
    if ($out && $wrapper) $out = "<$wrapper>$out</$wrapper>";

    if ($return) return $out;
    echo $out;
    return (bool)$out;
}

/**
 * Print the search form
 *
 * If the first parameter is given a div with the ID 'qsearch_out' will
 * be added which instructs the ajax pagequicksearch to kick in and place
 * its output into this div. The second parameter controls the propritary
 * attribute autocomplete. If set to false this attribute will be set with an
 * value of "off" to instruct the browser to disable it's own built in
 * autocompletion feature (MSIE and Firefox)
 *
 * @param bool $ajax
 * @param bool $autocomplete
 * @return bool
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_searchform($ajax = true, $autocomplete = true)
{
    return SearchForm::fromRequest()->show($ajax, $autocomplete);
}

/**
 * Print the breadcrumbs trace
 *
 * @param string $sep Separator between entries
 * @param bool $return return or print
 * @return bool|string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_breadcrumbs($sep = null, $return = false)
{
    return Navigation::fromRequest()->showTrace($sep, $return);
}

/**
 * Hierarchical breadcrumbs
 *
 * This code was suggested as replacement for the usual breadcrumbs.
 * It only makes sense with a deep site structure.
 *
 * @param string $sep Separator between entries
 * @param bool $return return or print
 * @return bool|string
 *
 * @todo   May behave strangely in RTL languages
 * @author <fredrik@averpil.com>
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Nigel McNie <oracle.shinoda@gmail.com>
 * @author Sean Coates <sean@caedmon.net>
 */
function tpl_youarehere($sep = null, $return = false)
{
    return Navigation::fromRequest()->showHierarchy($sep, $return);
}

/**
 * Print info if the user is logged in
 * and show full name in that case
 *
 * Could be enhanced with a profile link in future?
 *
 * @return bool
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_userinfo()
{
    return PageDetails::fromRequest()->showUser();
}

/**
 * Print some info about the current page
 *
 * @param bool $ret return content instead of printing it
 * @return bool|string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_pageinfo($ret = false)
{
    return PageDetails::fromRequest()->show($ret);
}

/**
 * Prints or returns the name of the given page (current one if none given).
 *
 * If useheading is enabled this will use the first headline else
 * the given ID is used.
 *
 * @param string $id page id
 * @param bool $ret return content instead of printing
 * @return bool|string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_pagetitle($id = null, $ret = false)
{
    return PageTitle::fromRequest()->show($id, $ret);
}

/**
 * Returns the requested EXIF/IPTC tag from the current image
 *
 * If $tags is an array all given tags are tried until a
 * value is found. If no value is found $alt is returned.
 *
 * Which texts are known is defined in the functions _exifTagNames
 * and _iptcTagNames() in inc/jpeg.php (You need to prepend IPTC
 * to the names of the latter one)
 *
 * Only allowed in: detail.php
 *
 * @param array|string $tags tag or array of tags to try
 * @param string $alt alternative output if no data was found
 * @param null|string $src the image src, uses global $SRC if not given
 * @return string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_img_getTag($tags, $alt = '', $src = null)
{
    return ImageMetadata::fromRequest()->getTag($tags, $alt, $src);
}


/**
 * Garbage collects up the open JpegMeta object.
 */
function tpl_img_close()
{
    ImageMetadata::fromRequest()->close();
}

/**
 * Prints a html description list of the metatags of the current image
 */
function tpl_img_meta()
{
    ImageMetadata::fromRequest()->show();
}

/**
 * Returns metadata as configured in mediameta config file, ready for creating html
 *
 * @return array with arrays containing the entries:
 *   - string langkey  key to lookup in the $lang var, if not found printed as is
 *   - string type     type of value
 *   - string value    tag value (unescaped)
 */
function tpl_get_img_meta()
{
    return ImageMetadata::fromRequest()->getTags();
}

/**
 * Prints the image with a link to the full sized version
 *
 * Only allowed in: detail.php
 *
 * @triggers TPL_IMG_DISPLAY
 * @param int $maxwidth - maximal width of the image
 * @param int $maxheight - maximal height of the image
 * @param bool $link - link to the orginal size?
 * @param array $params - additional image attributes
 * @return bool Result of TPL_IMG_DISPLAY
 */
function tpl_img($maxwidth = 0, $maxheight = 0, $link = true, $params = null)
{
    return DetailImage::fromRequest()->show($maxwidth, $maxheight, $link, $params);
}

/**
 * Default action for TPL_IMG_DISPLAY
 *
 * @param array $data
 * @return bool
 */
function _tpl_img_action($data)
{
    return DetailImage::showTag($data);
}

/**
 * This function inserts a small gif which in reality is the indexer function.
 *
 * Should be called somewhere at the very end of the main.php template
 *
 * @return bool
 */
function tpl_indexerWebBug()
{
    return PageDetails::fromRequest()->showTaskRunner();
}

/**
 * tpl_getConf($id)
 *
 * use this function to access template configuration variables
 *
 * @param string $id name of the value to access
 * @param mixed $notset what to return if the setting is not available
 * @return mixed
 */
function tpl_getConf($id, $notset = false)
{
    return TemplateConfig::get($id, $notset);
}

/**
 * tpl_loadConfig()
 *
 * reads all template configuration variables
 * this function is automatically called by tpl_getConf()
 *
 * @return false|array
 */
function tpl_loadConfig()
{
    return TemplateConfig::load();
}

// language methods

/**
 * tpl_getLang($id)
 *
 * use this function to access template language variables
 *
 * @param string $id key of language string
 * @return string
 */
function tpl_getLang($id)
{
    return TemplateLanguage::fromConfig()->get($id);
}

/**
 * Retrieve a language dependent file and pass to xhtml renderer for display
 * template equivalent of p_locale_xhtml()
 *
 * @param string $id id of language dependent wiki page
 * @return  string     parsed contents of the wiki page in xhtml format
 */
function tpl_locale_xhtml($id)
{
    return TemplateLanguage::fromConfig()->getText($id);
}

/**
 * Prepends appropriate path for a language dependent filename
 *
 * @param string $id id of localized text
 * @return string wiki text
 */
function tpl_localeFN($id)
{
    return TemplateLanguage::fromConfig()->getFile($id);
}

/**
 * prints the "main content" in the mediamanager popup
 *
 * Depending on the user's actions this may be a list of
 * files in a namespace, the meta editing dialog or
 * a message of referencing pages
 *
 * Only allowed in mediamanager.php
 *
 * @triggers MEDIAMANAGER_CONTENT_OUTPUT
 * @param bool $fromajax - set true when calling this function via ajax
 * @param string $sort
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_mediaContent($fromajax = false, $sort = 'natural')
{
    MediaPopup::fromRequest()->showContent($fromajax, $sort);
}

/**
 * Prints the central column in full-screen media manager
 * Depending on the opened tab this may be a list of
 * files in a namespace, upload form or search form
 *
 * @author Kate Arzamastseva <pshns@ukr.net>
 */
function tpl_mediaFileList()
{
    MediaFilePanel::fromRequest()->show();
}

/**
 * Prints the third column in full-screen media manager
 * Depending on the opened tab this may be details of the
 * selected file, the meta editing dialog or
 * list of file revisions
 *
 * @param string $image
 * @param boolean $rev
 *
 * @author Kate Arzamastseva <pshns@ukr.net>
 */
function tpl_mediaFileDetails($image, $rev)
{
    MediaDetailPanel::fromRequest()->show($image, $rev);
}

/**
 * prints the namespace tree in the mediamanager popup
 *
 * Only allowed in mediamanager.php
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_mediaTree()
{
    MediaPopup::fromRequest()->showTree();
}

/**
 * Print a informational line about the used license
 *
 * @param string $img print image? (|button|badge)
 * @param bool $imgonly skip the textual description?
 * @param bool $return when true don't print, but return HTML
 * @param bool $wrap wrap in div with class="license"?
 * @return string
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_license($img = 'badge', $imgonly = false, $return = false, $wrap = true)
{
    return LicenseNotice::fromConfig()->show($img, $imgonly, $return, $wrap);
}

/**
 * Includes the rendered HTML of a given page
 *
 * This function is useful to populate sidebars or similar features in a
 * template
 *
 * @param string $pageid The page name you want to include
 * @param bool $print Should the content be printed or returned only
 * @param bool $propagate Search higher namespaces, too?
 * @param bool $useacl Include the page only if the ACLs check out?
 * @return bool|null|string
 */
function tpl_include_page($pageid, $print = true, $propagate = false, $useacl = true)
{
    return PageContent::includePage($pageid, $print, $propagate, $useacl);
}

/**
 * Tries to send already created content right to the browser
 *
 * Wraps around ob_flush() and flush()
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function tpl_flush()
{
    if (ob_get_level() > 0) ob_flush();
    flush();
}

/**
 * Tries to find a ressource file in the given locations.
 *
 * If a given location starts with a colon it is assumed to be a media
 * file, otherwise it is assumed to be relative to the current template
 *
 * @param string[] $search locations to look at
 * @param bool $abs if to use absolute URL
 * @param array    &$imginfo filled with getimagesize()
 * @param bool $fallback use fallback image if target isn't found or return 'false' if potential
 *                                false result is required
 * @return string
 *
 * @author Andreas  Gohr <andi@splitbrain.org>
 */
function tpl_getMediaFile($search, $abs = false, &$imginfo = null, $fallback = true)
{
    return TemplateResources::fromConfig()->getUrl($search, $abs, $imginfo, $fallback);
}

/**
 * PHP include a file
 *
 * either from the conf directory if it exists, otherwise use
 * file in the template's root directory.
 *
 * The function honours config cascade settings and looks for the given
 * file next to the ´main´ config files, in the order protected, local,
 * default.
 *
 * Note: no escaping or sanity checking is done here. Never pass user input
 * to this function!
 *
 * @param string $file
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Anika Henke <anika@selfthinker.org>
 */
function tpl_includeFile($file)
{
    TemplateResources::fromConfig()->includeFile($file);
}

/**
 * Returns <link> tag for various icon types (favicon|mobile|generic)
 *
 * @param array $types - list of icon types to display (favicon|mobile|generic)
 * @return string
 *
 * @author Anika Henke <anika@selfthinker.org>
 */
function tpl_favicon($types = ['favicon'])
{
    return TemplateResources::fromConfig()->getIconTags($types);
}

/**
 * Prints full-screen media manager
 *
 * @author Kate Arzamastseva <pshns@ukr.net>
 */
function tpl_media()
{
    MediaPage::show();
}

/**
 * Return useful layout classes
 *
 * @return string
 *
 * @author Anika Henke <anika@selfthinker.org>
 */
function tpl_classes()
{
    return CssClasses::fromRequest()->get();
}

/**
 * Create event for tools menues
 *
 * @param string $toolsname name of menu
 * @param array $items
 * @param string $view e.g. 'main', 'detail', ...
 *
 * @author Anika Henke <anika@selfthinker.org>
 * @deprecated 2017-09-01 see devel:menus
 */
function tpl_toolsevent($toolsname, $items, $view = 'main')
{
    dbg_deprecated('see devel:menus');
    $data = ['view' => $view, 'items' => $items];

    $hook = 'TEMPLATE_' . strtoupper($toolsname) . '_DISPLAY';
    $evt = new Event($hook, $data);
    if ($evt->advise_before()) {
        foreach ($evt->data['items'] as $html) echo $html;
    }
    $evt->advise_after();
}
