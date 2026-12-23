<?php

use dokuwiki\Cache\Cache;
use dokuwiki\Extension\Plugin;
use dokuwiki\Feed\FeedProvider;
use dokuwiki\plugin\feedexport\FeedCreator;
use dokuwiki\plugin\feedexport\FeedCreatorOptions;

/**
 * Sends changes, search results or a list of pages as RSS or Atom
 */
class helper_plugin_feedexport_feed extends Plugin implements FeedProvider
{
    /** @inheritdoc */
    public function sendFeed(): void
    {
        global $conf;
        global $INPUT;

        $options = new FeedCreatorOptions();

        // we only cache the recent cache, but do so based on dynamic parameters
        // other modes are never cached and always created on the fly
        $cache = null;
        $depends = [];
        $cacheKey = $options->getCacheKey([
            $INPUT->server->str('REMOTE_USER'),
            $INPUT->server->str('HTTP_HOST'),
            $INPUT->server->str('SERVER_PORT'),
        ]);
        if ($cacheKey !== null) {
            $cache = new Cache($cacheKey, '.feed');

            // prepare cache depends
            $depends['files'] = getConfigFiles('main');
            $depends['age'] = $conf['rss_update'];
            $depends['purge'] = $INPUT->bool('purge');
        }

        // check cacheage and deliver if nothing has changed since last
        // time or the update interval has not passed, also handles conditional requests
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        header('Content-Type: ' . $options->getMimeType());
        header('X-Robots-Tag: noindex');
        if ($cache?->useCache($depends)) {
            http_conditionalRequest($cache->getTime());
            if ($conf['allowdebug']) header("X-CacheUsed: $cache->cache");
            echo $cache->retrieveCache();
            return;
        }
        http_conditionalRequest(time());

        // create new feed
        try {
            $feed = (new FeedCreator($options))->build();
            $cache?->storeCache($feed);
            echo $feed;
        } catch (Exception $e) {
            http_status(500);
            echo '<error>' . hsc($e->getMessage()) . '</error>';
        }
    }
}
