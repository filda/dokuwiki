<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\PluginInterface;
use dokuwiki\Input\Input;
use dokuwiki\Ui\Admin;

/**
 * Content of the administration
 */
class AdminContent
{
    public function __construct(private readonly Input $input, private readonly bool $prependToc)
    {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $INFO, $INPUT;

        return new self($INPUT, !empty($INFO['prependTOC']));
    }

    /**
     * Handle the admin page contents
     *
     * @return bool
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function show()
    {
        global $TOC;

        $plugin = null;
        $class = $this->input->str('page');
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
            if ($this->prependToc) PageToc::fromRequest()->show();
            $plugin->html();
        } else {
            $admin = new Admin();
            $admin->show();
        }
        return true;
    }
}
