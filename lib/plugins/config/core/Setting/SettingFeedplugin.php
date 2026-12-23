<?php

namespace dokuwiki\plugin\config\core\Setting;

/**
 * Offers the plugins that have a helper component "feed", see dokuwiki\Feed\FeedProvider
 */
class SettingFeedplugin extends SettingMultichoice
{
    /** @inheritdoc */
    public function initialize($default = null, $local = null, $protected = null): void
    {
        foreach (plugin_list('helper') as $component) {
            if (str_ends_with($component, '_feed')) {
                $this->choices[] = substr($component, 0, -strlen('_feed'));
            }
        }

        parent::initialize($default, $local, $protected);
    }
}
