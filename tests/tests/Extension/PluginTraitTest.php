<?php

namespace dokuwiki\test\Extension;

use dokuwiki\Extension\AdminPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\PluginController;
use dokuwiki\Extension\PluginInterface;
use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\Logger;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * Info, language and configuration handling of plugins, with a temporary plugin dwtesttrait
 */
class PluginTraitTest extends DokuWikiTest
{
    use MessageCollector;

    private const PLUGIN = DOKU_PLUGIN . 'dwtesttrait/';

    /** @var list<string> error log messages */
    private array $errors = [];

    public function setUp(): void
    {
        global $plugin_controller, $EVENT_HANDLER;
        // no url and no email
        io_saveFile(
            self::PLUGIN . 'plugin.info.txt',
            "base dwtesttrait\nname Trait Test\nauthor Tester\ndate 2026-01-02\ndesc Testing\n"
        );
        io_saveFile(self::PLUGIN . 'helper.php', <<<'PHP'
            <?php
            class helper_plugin_dwtesttrait extends \dokuwiki\Extension\Plugin
            {
            }
            PHP);
        io_saveFile(self::PLUGIN . 'helper/extra.php', <<<'PHP'
            <?php
            class helper_plugin_dwtesttrait_extra extends \dokuwiki\Extension\Plugin
            {
            }
            PHP);
        io_saveFile(self::PLUGIN . 'helper/fresh.php', <<<'PHP'
            <?php
            class helper_plugin_dwtesttrait_fresh extends \dokuwiki\Extension\Plugin
            {
                public function isSingleton()
                {
                    return false;
                }
            }
            PHP);
        io_saveFile(self::PLUGIN . 'admin.php', <<<'PHP'
            <?php
            class admin_plugin_dwtesttrait extends \dokuwiki\Extension\AdminPlugin
            {
                public function html()
                {
                }
            }
            PHP);
        io_saveFile(self::PLUGIN . 'syntax.php', <<<'PHP'
            <?php
            class syntax_plugin_dwtesttrait extends \dokuwiki\Extension\SyntaxPlugin
            {
                public function getType()
                {
                    return 'substition';
                }

                public function getSort()
                {
                    return 155;
                }

                public function handle($match, $state, $pos, \Doku_Handler $handler)
                {
                    return [];
                }

                public function render($format, \Doku_Renderer $renderer, $data)
                {
                    return false;
                }
            }
            PHP);
        io_saveFile(self::PLUGIN . 'lang/en/lang.php', "<?php\n\$lang['hello'] = 'Hello';\n\$lang['bye'] = 'Bye';\n");
        io_saveFile(self::PLUGIN . 'lang/de/lang.php', "<?php\n\$lang['hello'] = 'Hallo';\n");
        io_saveFile(self::PLUGIN . 'conf/default.php', "<?php\n\$conf['color'] = 'red';\n\$conf['size'] = 3;\n");
        parent::setUp();
        /** @var PluginController $plugin_controller */
        $plugin_controller->enable('dwtesttrait');

        $this->errors = [];
        $EVENT_HANDLER->register_hook('LOGGER_DATA_FORMAT', 'BEFORE', null, function (Event $event) {
            /** @var array{facility: string, message: string} $data */
            $data = $event->data;
            if ($data['facility'] === Logger::LOG_ERROR) $this->errors[] = $data['message'];
            $event->preventDefault(); // nothing written to the log files
        });
    }

    public function tearDown(): void
    {
        io_rmdir(self::PLUGIN, true);
        io_rmdir(DOKU_CONF . 'plugin_lang/dwtesttrait', true);
        parent::tearDown();
    }

    /**
     * A new instance of the given plugin, the classes are unknown to static analysis
     */
    private function plugin(string $type = 'helper', string $name = 'dwtesttrait'): PluginInterface
    {
        $plugin = plugin_load($type, $name, true);
        $this->assertInstanceOf(PluginInterface::class, $plugin);
        $this->assertSame($type . '_plugin_' . $name, $plugin::class);
        return $plugin;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(PluginInterface $plugin): array
    {
        /** @var array<string, mixed> */
        return self::callInaccessibleMethod($plugin, 'readDefaultSettings', []);
    }

    public function testInfoWithMissingFields(): void
    {
        $file = DOKU_PLUGIN . '/dwtesttrait/plugin.info.txt';

        $this->assertSame([
            'base' => 'dwtesttrait',
            'author' => 'Tester',
            'email' => 'unknown@example.com',
            'date' => '2026-01-02',
            'name' => 'Trait Test',
            'desc' => 'Testing',
            'url' => 'https://www.dokuwiki.org/plugins/dwtesttrait',
        ], $this->plugin()->getInfo());
        $this->assertSame([
            "Extension dwtesttrait does not provide a valid email in $file",
            "Extension dwtesttrait does not provide a valid url in $file",
        ], $this->errors);
    }

    public function testInfoWithoutInfoFile(): void
    {
        unlink(self::PLUGIN . 'plugin.info.txt');
        $file = DOKU_PLUGIN . '/dwtesttrait/plugin.info.txt';

        // a component belongs to the plugin before the second underscore
        $this->assertSame([
            'base' => 'dwtesttrait',
            'author' => 'Unknown',
            'email' => 'unknown@example.com',
            'date' => '0000-00-00',
            'name' => 'dwtesttrait plugin',
            'desc' => 'Unknown purpose - bad plugin.info.txt',
            'url' => 'https://www.dokuwiki.org/plugins/dwtesttrait',
        ], $this->plugin('helper', 'dwtesttrait_extra')->getInfo());
        $this->assertSame(["Extension dwtesttrait does not provide a plugin.info.txt in $file"], $this->errors);
    }

    public function testNames(): void
    {
        $extra = $this->plugin('helper', 'dwtesttrait_extra');

        $this->assertSame('helper', $extra->getPluginType());
        $this->assertSame('dwtesttrait', $extra->getPluginName());
        $this->assertSame('extra', $extra->getPluginComponent());
        $this->assertSame('', $this->plugin()->getPluginComponent());
        $this->assertTrue($extra->isSingleton());
    }

    public function testLoadHelper(): void
    {
        $plugin = $this->plugin();

        $helper = $plugin->loadHelper('dwtesttrait_extra');
        $this->assertSame('helper_plugin_dwtesttrait_extra', is_object($helper) ? $helper::class : null);
        $this->collectMessages();
        $this->assertNull($plugin->loadHelper('dwtestmissing', false));
        $this->assertSame([], $this->messages);
        $this->assertNull($plugin->loadHelper('dwtestmissing'));
        $this->assertSame(['Helper plugin dwtestmissing is not available or invalid.'], $this->messages);
    }

    public function testAdminAndSyntaxDefaults(): void
    {
        $admin = $this->plugin('admin');
        $this->assertInstanceOf(AdminPlugin::class, $admin);
        $this->assertSame(DOKU_PLUGIN . 'dwtesttrait/admin.svg', $admin->getMenuIcon());
        $this->assertSame(1000, $admin->getMenuSort());
        $this->assertSame([], $admin->getTOC());

        $syntax = $this->plugin('syntax');
        $this->assertInstanceOf(SyntaxPlugin::class, $syntax);
        $this->assertSame('normal', $syntax->getPType());
    }

    public function testSingletons(): void
    {
        $this->assertSame(plugin_load('helper', 'dwtesttrait'), plugin_load('helper', 'dwtesttrait'));

        $first = plugin_load('helper', 'dwtesttrait_fresh');
        $second = plugin_load('helper', 'dwtesttrait_fresh');
        $this->assertInstanceOf(PluginInterface::class, $first);
        $this->assertNotSame($first, $second);
    }

    public function testPluginInWrongDirectory(): void
    {
        io_saveFile(self::PLUGIN . 'plugin.info.txt', "base dwtestother\n");
        $this->collectMessages();

        $this->assertNull(plugin_load('helper', 'dwtesttrait_missing'));
        $this->assertSame(
            ["Plugin installed incorrectly. Rename plugin directory 'dwtesttrait' to 'dwtestother'."],
            $this->messages
        );
    }

    public function testInvalidPluginName(): void
    {
        global $plugin_controller;
        /** @var PluginController $plugin_controller */
        $plugin_controller->enable('dwtest-bad');
        $this->collectMessages();

        $this->assertNull(plugin_load('helper', 'dwtest-bad'));
        $plugin_controller->disable('dwtest-bad');
        $this->assertSame(
            [
                "Plugin name 'dwtest-bad' is not a valid plugin name, only the characters a-z and 0-9 are allowed. " .
                'Maybe the plugin has been installed in the wrong directory?',
            ],
            $this->messages
        );
    }

    public function testTranslationsAndOverrides(): void
    {
        global $conf;
        $conf['lang'] = 'de';
        io_saveFile(DOKU_CONF . 'plugin_lang/dwtesttrait/en/lang.php', "<?php\n\$lang['bye'] = 'See you';\n");
        io_saveFile(DOKU_CONF . 'plugin_lang/dwtesttrait/de/lang.php', "<?php\n\$lang['hello'] = 'Servus';\n");

        $plugin = $this->plugin();
        $this->assertSame('Servus', $plugin->getLang('hello'));
        $this->assertSame('See you', $plugin->getLang('bye'));
        $this->assertSame('', $plugin->getLang('unknown'));
    }

    public function testEnglishIgnoresOtherOverrides(): void
    {
        io_saveFile(DOKU_CONF . 'plugin_lang/dwtesttrait/de/lang.php', "<?php\n\$lang['hello'] = 'Servus';\n");

        $this->assertSame('Hello', $this->plugin()->getLang('hello'));
    }

    public function testConfiguration(): void
    {
        global $conf;
        $conf['plugin']['dwtesttrait'] = ['color' => 'blue'];

        $plugin = $this->plugin();
        $this->assertSame(['color' => 'red', 'size' => 3], $this->defaults($plugin));
        $this->assertSame('blue', $plugin->getConf('color'));
        $this->assertSame(3, $plugin->getConf('size'));
        $this->assertFalse($plugin->getConf('unknown'));
        $this->assertSame('x', $plugin->getConf('unknown', 'x'));
        // the defaults end up in the global configuration
        $this->assertSame(['color' => 'blue', 'size' => 3], $conf['plugin']['dwtesttrait']);
    }

    public function testNoDefaultSettings(): void
    {
        unlink(self::PLUGIN . 'conf/default.php');

        $this->assertSame([], $this->defaults($this->plugin()));
        $this->assertNull($this->plugin()->getConf('color', null));
    }
}
