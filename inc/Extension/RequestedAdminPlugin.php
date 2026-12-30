<?php

namespace dokuwiki\Extension;

use dokuwiki\Input\Input;

/**
 * The admin plugin chosen in the request
 */
class RequestedAdminPlugin
{
    public function __construct(
        private readonly PluginController $plugins,
        private readonly Input $input
    ) {
    }

    /**
     * Return the currently operating admin plugin or null
     * if not on an admin plugin page
     *
     * @return AdminPlugin|false|null false when no plugin was requested, null when it cannot be used
     */
    public function get()
    {
        $admin_plugin = false;

        if (($page = $this->input->str('page', '', true)) != '') {
            $pluginlist = $this->plugins->getList('admin');
            if (in_array($page, $pluginlist)) {
                // attempt to load the plugin
                /** @var AdminPlugin|null $admin_plugin */
                $admin_plugin = $this->plugins->load('admin', $page);
                // verify
                if ($admin_plugin && !$admin_plugin->isAccessibleByCurrentUser()) {
                    $admin_plugin = null;
                    $this->input->remove('page');
                    msg('For admins only', -1);
                }
            }
        }

        return $admin_plugin;
    }
}
