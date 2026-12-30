<?php

namespace dokuwiki\test\inc;

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * The admin plugin chosen in the request
 *
 * The plugin is kept in a static variable, so the tests that find one run in their own process.
 */
class RequestedAdminPluginTest extends DokuWikiTest
{
    use MessageCollector;

    /** @var string[] the plugins whose access was checked */
    private array $checked = [];

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
    }

    private function request(string $action, string $page): void
    {
        global $ACT, $INPUT;
        $ACT = $action;
        $INPUT->set('page', $page);
    }

    private function setAccess(bool $access): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook(
            'ADMINPLUGIN_ACCESS_CHECK',
            'BEFORE',
            null,
            function (Event $event) use ($access) {
                /** @var array{instance: AdminPlugin, hasAccess: bool} $data */
                $data = &$event->data;
                $this->checked[] = $data['instance']->getPluginName();
                $data['hasAccess'] = $access;
                $event->preventDefault();
            }
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideOtherRequests(): array
    {
        return [
            'list of the admin plugins' => ['admin', ''],
            'other action' => ['show', 'acl'],
            'unknown plugin' => ['admin', 'nope'],
            'plugin without an admin page' => ['admin', 'info'],
            'path' => ['admin', '../acl'],
        ];
    }

    #[DataProvider('provideOtherRequests')]
    public function testNoPlugin(string $action, string $page): void
    {
        global $INPUT;
        $this->setAccess(true);
        $this->request($action, $page);

        $this->assertFalse(plugin_getRequestAdminPlugin());
        $this->assertSame([], $this->checked);
        $this->assertSame([], $this->messages);
        $this->assertSame($page, $INPUT->str('page'));
    }

    #[RunInSeparateProcess]
    public function testPlugin(): void
    {
        global $INPUT;
        $this->setAccess(true);
        $this->request('admin', 'acl');

        $this->assertSame(plugin_load('admin', 'acl'), plugin_getRequestAdminPlugin());
        $this->assertSame(['acl'], $this->checked);
        $this->assertSame([], $this->messages);
        $this->assertSame('acl', $INPUT->str('page'));
    }

    #[RunInSeparateProcess]
    public function testPluginIsKept(): void
    {
        $this->setAccess(true);
        $this->request('admin', '');
        $this->assertFalse(plugin_getRequestAdminPlugin());

        $this->request('admin', 'acl');
        $plugin = plugin_getRequestAdminPlugin();
        $this->request('show', 'config');

        $this->assertSame($plugin, plugin_getRequestAdminPlugin());
        $this->assertSame(['acl'], $this->checked);
    }

    #[RunInSeparateProcess]
    public function testPluginWithoutAccess(): void
    {
        global $INPUT;
        $this->setAccess(false);
        $this->request('admin', 'acl');

        $this->assertNull(plugin_getRequestAdminPlugin());
        $this->assertSame(['For admins only'], $this->messages);
        $this->assertSame(['error'], $this->messageLevels);
        $this->assertFalse($INPUT->has('page'));

        $this->assertNull(plugin_getRequestAdminPlugin());
        $this->assertCount(1, $this->messages);
    }
}
