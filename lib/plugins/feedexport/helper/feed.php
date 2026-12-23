<?php

use dokuwiki\Extension\Plugin;
use dokuwiki\Feed\FeedProvider;

/**
 * Placeholder for the feed of the wiki: a single item saying that the export is missing
 */
class helper_plugin_feedexport_feed extends Plugin implements FeedProvider
{
    /** @inheritdoc */
    public function sendFeed(): void
    {
        global $conf;

        header('Content-Type: application/rss+xml; charset=utf-8');
        header('X-Robots-Tag: noindex');

        $title = hsc($conf['title']);
        $url = hsc(DOKU_URL);
        $message = hsc($this->getLang('missing'));

        echo <<<XML
        <?xml version="1.0" encoding="utf-8"?>
        <rss version="2.0">
            <channel>
                <title>$title</title>
                <link>$url</link>
                <description>$message</description>
                <item>
                    <title>$message</title>
                    <link>$url</link>
                    <guid isPermaLink="false">{$url}feed.php#missing</guid>
                </item>
            </channel>
        </rss>

        XML;
    }
}
