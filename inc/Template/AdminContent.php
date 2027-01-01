<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\PluginInterface;
use dokuwiki\Ui\Admin;

/**
 * Content of the administration
 */
class AdminContent
{
    /**
     * Handle the admin page contents
     *
     * @return bool
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function show()
    {
        global $INFO;
        global $TOC;
        global $INPUT;

        $plugin = null;
        $class = $INPUT->str('page');
        if (!empty($class)) {
            $pluginlist = plugin_list('admin');

            if (in_array($class, $pluginlist)) {
                // attempt to load the plugin
                /** @var AdminPlugin $plugin */
                $plugin = plugin_load('admin', $class);
            }
        }

        if ($plugin instanceof PluginInterface) {
            if (!is_array($TOC)) $TOC = $plugin->getTOC(); //if TOC wasn't requested yet
            if ($INFO['prependTOC']) PageToc::show();
            $plugin->html();
        } else {
            $admin = new Admin();
            $admin->show();
        }
        return true;
    }
}
