<?php

use PHPUnit\Framework\Attributes\CoversFunction;

#[CoversFunction('plugin_list')]
class PluginUtilsTest extends DokuWikiTest
{
    public function test_cache_cleaning_cleanToUnclean()
    {
        $expectedListOfPlugins = [
            'acl',
            'authplain',
            'config',
            'feedexport',
            'feedreader',
            'info',
            'usermanager',
            'xmlsitemap',
        ];

        $this->assertEquals($expectedListOfPlugins, plugin_list());
    }
}
