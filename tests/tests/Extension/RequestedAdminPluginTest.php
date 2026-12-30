<?php

namespace dokuwiki\test\Extension;

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\PluginController;
use dokuwiki\Extension\RequestedAdminPlugin;
use dokuwiki\Input\Input;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * Loading the admin plugin named in the request and the check of the access
 */
class RequestedAdminPluginTest extends DokuWikiTest
{
    use MessageCollector;

    private Input $input;

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
        $this->input = new Input();
    }

    private function load(string $page, ?PluginController $plugins = null): AdminPlugin|false|null
    {
        /** @var PluginController $plugin_controller */
        global $plugin_controller;
        $this->input->set('page', $page);
        return (new RequestedAdminPlugin($plugins ?? $plugin_controller, $this->input))->get();
    }

    private function setAccess(bool $access): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook(
            'ADMINPLUGIN_ACCESS_CHECK',
            'BEFORE',
            null,
            function (Event $event) use ($access) {
                /** @var array{hasAccess: bool} $data */
                $data = &$event->data;
                $data['hasAccess'] = $access;
                $event->preventDefault();
            }
        );
    }

    public function testPlugin(): void
    {
        $this->setAccess(true);

        $this->assertSame(plugin_load('admin', 'config'), $this->load('config'));
        $this->assertSame('config', $this->input->str('page'));
        $this->assertSame([], $this->messages);
    }

    public function testUnknownPlugin(): void
    {
        $this->assertFalse($this->load(''));
        $this->assertFalse($this->load('nope'));
        $this->assertSame('nope', $this->input->str('page'));
        $this->assertSame([], $this->messages);
    }

    public function testPluginWithoutAccess(): void
    {
        $this->setAccess(false);

        $this->assertNull($this->load('config'));
        $this->assertFalse($this->input->has('page'));
        $this->assertSame(['For admins only'], $this->messages);
    }

    public function testPluginThatCannotBeLoaded(): void
    {
        $plugins = $this->createStub(PluginController::class);
        $plugins->method('getList')->willReturn(['broken']);
        $plugins->method('load')->willReturn(null);

        $this->assertNull($this->load('broken', $plugins));
        $this->assertSame('broken', $this->input->str('page'));
        $this->assertSame([], $this->messages);
    }
}
