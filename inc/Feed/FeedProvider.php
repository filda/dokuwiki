<?php

namespace dokuwiki\Feed;

/**
 * A plugin that generates what feed.php returns, in any format
 *
 * It is the helper component "feed" of the plugin selected in the setting feedplugin.
 */
interface FeedProvider
{
    /**
     * Send the headers and the content for the current request
     */
    public function sendFeed(): void;
}
