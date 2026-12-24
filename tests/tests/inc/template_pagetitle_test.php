<?php

use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class template_pagetitle_test extends DokuWikiTest {

    function test_localID() {
        global $ID,$ACT;


        $id = 'foo:bar';

        $ACT = 'show';
        $this->assertEquals('foo:bar', tpl_pagetitle($id, true));
    }

    function test_globalID() {
        global $ID,$ACT;


        $ID = 'foo:bar';

        $ACT = 'show';
        $this->assertEquals('foo:bar', tpl_pagetitle(null, true));
    }

    function test_adminTitle() {
        global $ID,$ACT;

        $ID = 'foo:bar';

        $ACT = 'admin';
        $this->assertEquals('Admin', tpl_pagetitle(null, true));
    }

    // plugin_getRequestAdminPlugin() keeps the loaded plugin in a static variable
    #[RunInSeparateProcess]
    public function testAdminPluginTitle(): void
    {
        global $ID,$ACT,$INPUT,$conf,$USERINFO;

        if (!plugin_load('admin', 'acl')) {
            $this->markTestSkipped('ACL plugin not found, unable to test admin plugin titles');
            return;
        }

        $ID = 'foo:bar';
        $ACT = 'admin';
        $conf['lang'] = 'en';
        $INPUT->set('page', 'acl');

        $INPUT->server->set('REMOTE_USER', 'testuser'); // this user is admin
        $this->assertEquals('Access Control List Management', tpl_pagetitle(null, true));
    }

    function test_nonPageFunctionTitle() {
        global $ID,$ACT;

        $ID = 'foo:bar';

        $ACT = 'index';
        $this->assertEquals('Sitemap', tpl_pagetitle(null, true));
    }

    function test_pageFunctionTitle() {
        global $ID,$ACT;

        $ID = 'foo:bar';

        $ACT = 'revisions';
        $this->assertEquals('foo:bar - Old revisions', tpl_pagetitle(null, true));
    }
}
