<?php

namespace dokuwiki\test\Cli;

use dokuwiki\Cli\PluginCommand;
use dokuwiki\Extension\PluginController;
use dokuwiki\test\mock\CliLogRecorder;
use dokuwiki\test\mock\EchoCliPlugin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

/**
 * The bundled php-cli still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class PluginCommandTest extends CommandTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        // TableFormatter would ask the terminal
        $_SERVER['COLUMNS'] = '80';
    }

    /**
     * @param list<string> $arguments
     * @param list<string> $plugins names of the plugins with a command line tool
     */
    private function runPluginCommand(array $arguments, array $plugins = [], bool $enabled = true): string
    {
        $controller = $this->createStub(PluginController::class);
        $controller->method('getList')->willReturn($plugins);
        $controller->method('isEnabled')->willReturn($enabled);

        return $this->runCommand(
            static fn() => new class ($controller, false) extends PluginCommand {
                use CliLogRecorder;

                /**
                 * @param \Throwable|string $error
                 * @param array<string, mixed> $context
                 */
                public function fatal($error, array $context = []): void
                {
                    echo 'fatal: ' . $this->interpolate(is_string($error) ? $error : $error->getMessage(), $context);
                }
            },
            $arguments
        );
    }

    public function testListsPluginsByName(): void
    {
        $output = $this->runPluginCommand([], ['usermanager', 'nosuchplugin', 'extension']);

        $this->assertStringContainsString('USAGE', $output);
        $this->assertMatchesRegularExpression('/AVAILABLE PLUGINS:\n +extension .*\n +usermanager /s', $output);
        $this->assertStringNotContainsString('nosuchplugin', $output);
    }

    public function testNoPlugins(): void
    {
        $this->assertStringContainsString('No plugins providing CLI components', $this->runPluginCommand([]));
    }

    public function testRunsPluginWithRemainingArguments(): void
    {
        class_alias(EchoCliPlugin::class, 'cli_plugin_echo');

        $this->assertSame('HELLO WORLD', $this->runPluginCommand(['echo', '--loud', 'hello', 'world']));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function unavailable(): array
    {
        return [
            'unknown plugin' => ['nosuchplugin', true],
            'disabled plugin' => ['usermanager', false],
        ];
    }

    #[DataProvider('unavailable')]
    public function testUnavailablePlugin(string $name, bool $enabled): void
    {
        $this->assertSame("fatal: Command $name not found.", $this->runPluginCommand([$name], [], $enabled));
    }
}
