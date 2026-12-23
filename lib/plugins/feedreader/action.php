<?php

use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\EventHandler;
use dokuwiki\plugin\feedreader\FeedParser;

/**
 * Provides FeedParser under the names that other plugins use
 */
class action_plugin_feedreader extends ActionPlugin
{
    /** @inheritdoc */
    public function register(EventHandler $controller): void
    {
        foreach (['FeedParser', 'dokuwiki\\Feed\\FeedParser'] as $name) {
            if (!class_exists($name, false)) {
                class_alias(FeedParser::class, $name);
            }
        }
    }
}
