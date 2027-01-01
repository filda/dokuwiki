<?php

namespace dokuwiki\Template;

use dokuwiki\ActionRouter;
use dokuwiki\Action\Exception\FatalException;
use dokuwiki\Extension\Event;

/**
 * Content of the page for the template
 */
class PageContent
{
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
    public static function show($prependTOC = true)
    {
        global $ACT;
        global $INFO;
        $INFO['prependTOC'] = $prependTOC;

        ob_start();
        Event::createAndTrigger('TPL_ACT_RENDER', $ACT, 'tpl_content_core');
        $html_output = ob_get_clean();
        Event::createAndTrigger('TPL_CONTENT_DISPLAY', $html_output, function ($html_output) {
            echo $html_output;
        });

        return !empty($html_output);
    }

    /**
     * Default Action of TPL_ACT_RENDER
     *
     * @return bool
     */
    public static function showAction()
    {
        $router = ActionRouter::getInstance();
        try {
            $router->getAction()->tplContent();
        } catch (FatalException $e) {
            // there was no content for the action
            msg(hsc($e->getMessage()), -1);
            return false;
        }
        return true;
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
    public static function includePage($pageid, $print = true, $propagate = false, $useacl = true)
    {
        if ($propagate) {
            $pageid = page_findnearest($pageid, $useacl);
        } elseif ($useacl && auth_quickaclcheck($pageid) == AUTH_NONE) {
            return false;
        }
        if (!$pageid) return false;

        global $TOC;
        $oldtoc = $TOC;
        $html = p_wiki_xhtml($pageid, '', false);
        $TOC = $oldtoc;

        if ($print) echo $html;
        return $html;
    }
}
