<?php

namespace dokuwiki\test\Cli;

use dokuwiki\Cli\StripLangsCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

/**
 * The bundled php-cli still has implicitly nullable parameters, which PHP 8.4 reports when loading it.
 */
#[IgnoreDeprecations('Implicitly marking parameter \$\w+ as nullable is deprecated')]
class StripLangsCommandTest extends CommandTestCase
{
    private const LANG_DIRS = ['inc/lang', 'lib/plugins/one/lang', 'lib/tpl/two/lang'];

    private string $root;

    public function setUp(): void
    {
        parent::setUp();
        $this->root = self::getTmpDir() . '/striplangs';
        foreach (self::LANG_DIRS as $dir) {
            foreach (['cs', 'de', 'en', 'fr'] as $lang) {
                mkdir("$this->root/$dir/$lang", 0700, true);
                file_put_contents("$this->root/$dir/$lang/lang.php", '');
            }
            file_put_contents("$this->root/$dir/readme.txt", '');
        }
        mkdir("$this->root/lib/plugins/nolang/de", 0700, true);
        file_put_contents("$this->root/lib/plugins/plugin.php", '');
    }

    protected function tearDown(): void
    {
        \TestUtils::rdelete($this->root);
        parent::tearDown();
    }

    /**
     * @return array<string, array{list<string>, list<string>}>
     */
    public static function options(): array
    {
        return [
            'nothing chosen' => [[], ['cs', 'de', 'en', 'fr']],
            'english only' => [['--english-only'], ['en']],
            'keep one' => [['--keep', 'de'], ['de', 'en']],
            'keep more' => [['--keep', 'cs,en,fr'], ['cs', 'en', 'fr']],
            'keep wins' => [['--english-only', '--keep', 'de'], ['de', 'en']],
        ];
    }

    /**
     * @param list<string> $arguments
     * @param list<string> $expected
     */
    #[DataProvider('options')]
    public function testRemovesLanguages(array $arguments, array $expected): void
    {
        $output = $this->runCommand(fn() => new StripLangsCommand($this->root, false), $arguments);

        foreach (self::LANG_DIRS as $dir) {
            $this->assertSame(
                [...$expected, 'readme.txt'],
                array_values(array_diff((array)scandir("$this->root/$dir"), ['.', '..'])),
                $dir
            );
        }
        $this->assertDirectoryExists("$this->root/lib/plugins/nolang/de");
        $this->assertSame($arguments === [], str_contains($output, 'USAGE'));
    }

    public function testMissingDirectories(): void
    {
        \TestUtils::rdelete("$this->root/lib");
        $this->runCommand(fn() => new StripLangsCommand($this->root, false), ['--english-only']);

        $this->assertDirectoryDoesNotExist("$this->root/inc/lang/de");
    }
}
