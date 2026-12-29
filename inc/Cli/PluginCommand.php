<?php

namespace dokuwiki\Cli;

use dokuwiki\Extension\CLIPlugin;
use dokuwiki\Extension\PluginController;
use splitbrain\phpcli\CLI;
use splitbrain\phpcli\Colors;
use splitbrain\phpcli\Options;
use splitbrain\phpcli\TableFormatter;

/**
 * Runs the command line tools of plugins
 */
class PluginCommand extends CLI
{
    public function __construct(
        protected readonly PluginController $pluginController,
        bool $autocatch = true
    ) {
        parent::__construct($autocatch);
    }

    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        $options->setHelp('Excecutes Plugin command line tools');
        $options->registerArgument('plugin', 'The plugin CLI you want to run. Leave off to see list', false);
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        $arguments = $options->getArgs();
        if ($arguments === []) {
            echo $options->help();
            $this->listPlugins();
            return;
        }

        // the plugin parses its own options, php-cli reads them from here
        global $argv;
        $argv = $arguments;

        $plugin = $this->loadPlugin($arguments[0]);
        if ($plugin instanceof CLIPlugin) {
            $plugin->run();
        } else {
            $this->fatal('Command {cmd} not found.', ['cmd' => $arguments[0]]);
        }
    }

    /**
     * List available plugins
     */
    protected function listPlugins(): void
    {
        echo "\n";
        echo "\n";
        echo $this->colors->wrap('AVAILABLE PLUGINS:', Colors::C_BROWN);
        echo "\n";

        $list = $this->pluginController->getList('cli');
        sort($list);
        if ($list === []) {
            echo $this->colors->wrap("  No plugins providing CLI components available\n", Colors::C_RED);
            return;
        }

        $tf = new TableFormatter($this->colors);
        foreach ($list as $name) {
            $plugin = $this->loadPlugin($name);
            if (!$plugin instanceof CLIPlugin) {
                continue;
            }
            $info = $plugin->getInfo();

            echo $tf->format(
                [2, '30%', '*'], // @phpstan-ignore argument.type (percentages and * are supported)
                ['', $name, $info['desc'] ?? ''],
                ['', Colors::C_CYAN, '']
            );
        }
    }

    /**
     * Instantiate a CLI plugin
     */
    protected function loadPlugin(string $name): ?CLIPlugin
    {
        [$basename] = explode('_', $name); // might be a sub component
        if (!$this->pluginController->isEnabled($basename)) {
            return null;
        }

        $class = "cli_plugin_$name";
        if (!class_exists($class)) {
            return null;
        }
        $plugin = new $class();
        return $plugin instanceof CLIPlugin ? $plugin : null;
    }
}
