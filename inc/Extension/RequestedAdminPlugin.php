<?php

namespace dokuwiki\Extension;

/**
 * The admin plugin chosen in the request
 */
class RequestedAdminPlugin
{
    /**
     * Return the currently operating admin plugin or null
     * if not on an admin plugin page
     *
     * @return AdminPlugin|false|null false when no plugin was requested, null when it cannot be used
     */
    public static function get()
    {
        static $admin_plugin = false;
        global $ACT,$INPUT,$INFO;

        if ($admin_plugin === false) {
            if (($ACT == 'admin') && ($page = $INPUT->str('page', '', true)) != '') {
                $pluginlist = plugin_list('admin');
                if (in_array($page, $pluginlist)) {
                    // attempt to load the plugin
                    /** @var $admin_plugin AdminPlugin */
                    $admin_plugin = plugin_load('admin', $page);
                    // verify
                    if ($admin_plugin && !$admin_plugin->isAccessibleByCurrentUser()) {
                        $admin_plugin = null;
                        $INPUT->remove('page');
                        msg('For admins only', -1);
                    }
                }
            }
        }

        return $admin_plugin;
    }
}
