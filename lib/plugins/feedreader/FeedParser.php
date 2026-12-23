<?php

namespace dokuwiki\plugin\feedreader;

/**
 * Placeholder for plugins that read feeds, such as gallery: they get an exception they can handle
 * instead of a missing class
 */
class FeedParser
{
    /**
     * @throws \RuntimeException always
     */
    public function __construct()
    {
        throw new \RuntimeException((new \syntax_plugin_feedreader())->getLang('missing'));
    }
}
