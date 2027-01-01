<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\AdminPlugin;

/**
 * Title of the page for the browser
 */
class PageTitle
{
    public function __construct(
        private readonly string $page,
        private readonly string $action,
        private readonly string $language
    ) {
    }

    public static function fromRequest(): self
    {
        global $ACT, $conf, $ID;

        return new self((string)$ID, (string)$ACT, $conf['lang']);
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
    public function show($id = null, $ret = false)
    {
        global $lang;

        if (is_null($id)) {
            $id = $this->page;
        }

        $name = $id;
        if (useHeading('navigation')) {
            $first_heading = p_get_first_heading($id);
            if ($first_heading) $name = $first_heading;
        }

        // default page title is the page name, modify with the current action
        switch ($this->action) {
            // admin functions
            case 'admin':
                $page_title = $lang['btn_admin'];
                // try to get the plugin name
                /** @var AdminPlugin $plugin */
                if ($plugin = plugin_getRequestAdminPlugin()) {
                    $plugin_title = $plugin->getMenuText($this->language);
                    $page_title = $plugin_title ?: $plugin->getPluginName();
                }
                break;

            // show action as title
            case 'login':
            case 'profile':
            case 'register':
            case 'resendpwd':
            case 'index':
            case 'search':
                $page_title = $lang['btn_' . $this->action];
                break;

            // add pen during editing
            case 'edit':
            case 'preview':
                $page_title = "✎ " . $name;
                break;

            // add action to page name
            case 'revisions':
                $page_title = $name . ' - ' . $lang['btn_revs'];
                break;

            // add action to page name
            case 'backlink':
            case 'recent':
            case 'subscribe':
                $page_title = $name . ' - ' . $lang['btn_' . $this->action];
                break;

            default: // SHOW and anything else not included
                $page_title = $name;
        }

        if ($ret) {
            return hsc($page_title);
        }
        echo hsc($page_title);
        return true;
    }
}
