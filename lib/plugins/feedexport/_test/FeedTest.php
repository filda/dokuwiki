<?php

namespace dokuwiki\plugin\feedexport\test;

use PHPUnit\Framework\Attributes\Group;

#[Group('plugin_feedexport')]
#[Group('plugins')]
#[Group('bundled_plugins')]
class FeedTest extends \DokuWikiTest
{
    public function testRecentChanges(): void
    {
        saveWikiText('feedexport', 'Some text', 'test summary');

        $response = (new \TestRequest())->get(['type' => 'rss2'], '/feed.php');

        $feed = simplexml_load_string($response->getContent());
        $this->assertNotFalse($feed);
        $this->assertSame('feedexport - test summary', (string) $feed->channel->item->title);
    }

    public function testUnknownPluginIsReported(): void
    {
        global $conf;
        $conf['feedplugin'] = 'acl';

        $response = (new \TestRequest())->get([], '/feed.php');

        $this->assertStringContainsString('No plugin for the feed', $response->getContent());
    }

    public function testOfferedInConfiguration(): void
    {
        $setting = (new \dokuwiki\plugin\config\core\Configuration())->getSettings()['feedplugin'];

        $this->assertFalse($setting->update('nonexistent'));
        $this->assertStringContainsString('value="feedexport"', $setting->html(new \admin_plugin_config())[1]);
    }
}
