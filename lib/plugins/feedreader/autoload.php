<?php

use dokuwiki\plugin\feedreader\FeedParser;

// Names under which other plugins know the class. Loaded on demand, SimplePie is large.
spl_autoload_register(static function (string $class): void {
    if (in_array($class, ['FeedParser', 'dokuwiki\\Feed\\FeedParser'], true)) {
        class_alias(FeedParser::class, $class);
    }
});
