<?php

namespace dokuwiki\test\Install;

use dokuwiki\Install\Installer;
use dokuwiki\PassHash;
use PHPUnit\Framework\Attributes\DataProvider;

class InstallerTest extends InstallerTestCase
{
    private function installer(): Installer
    {
        return new Installer($this->dir, $this->dir . 'conf/', $this->strings(), $this->dir);
    }

    /**
     * @param array<string, string> $data
     */
    private function install(array $data): Installer
    {
        $installer = $this->installer();
        $data = $installer->normalizeData($data, true);
        $this->assertTrue($installer->checkData($data));
        $this->assertTrue($installer->storeData($data, 'cs'));
        $this->assertSame([], $installer->getErrors());
        return $installer;
    }

    /**
     * @return array<string, mixed> $conf of the written local.php
     */
    private function localConfig(): array
    {
        $conf = [];
        include $this->dir . 'conf/local.php';
        return $conf;
    }

    /**
     * @param string[] $missing
     */
    private function installerWithout(array $missing, string $version = '8.4.0'): Installer
    {
        return new class ($this->dir, $this->strings(), $missing, $version) extends Installer {
            /**
             * @param array<string, string> $lang
             * @param string[] $missing
             */
            public function __construct(
                string $directory,
                array $lang,
                private readonly array $missing,
                private readonly string $version
            ) {
                parent::__construct($directory, $directory . 'conf/', $lang);
            }

            protected function phpVersion(): string
            {
                return $this->version;
            }

            protected function functionExists(string $name): bool
            {
                return !in_array($name, $this->missing);
            }
        };
    }

    public function testFunctions(): void
    {
        $installer = $this->installer();

        $this->assertTrue($installer->checkFunctions());
    }

    public function testMissingFunction(): void
    {
        global $lang;
        $installer = $this->installerWithout(['glob', 'chmod']);

        $this->assertFalse($installer->checkFunctions());
        $this->assertSame(
            [sprintf($lang['i_funcna'], 'chmod'), sprintf($lang['i_funcna'], 'glob')],
            $installer->getErrors()
        );
    }

    public function testMailIsOptional(): void
    {
        global $lang;
        $installer = $this->installerWithout(['mail']);

        $this->assertTrue($installer->checkFunctions());
        $this->assertSame([sprintf($lang['i_funcnmail'], '')], $installer->getErrors());
    }

    public function testOldPhp(): void
    {
        global $lang;
        $installer = $this->installerWithout([], '8.2.29');

        $this->assertFalse($installer->checkFunctions());
        $this->assertSame([sprintf($lang['i_phpver'], '8.2.29', '8.3.0')], $installer->getErrors());
    }

    public function testPermissions(): void
    {
        $this->assertTrue($this->installer()->checkPermissions());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function neededDirectories(): array
    {
        $directories = ['conf/'];
        foreach (
            ['pages', 'attic', 'media', 'media_attic', 'media_meta', 'meta', 'cache', 'locks', 'index', 'tmp'] as $name
        ) {
            $directories[] = "data/$name";
        }
        return array_combine($directories, array_map(static fn($directory) => [$directory], $directories));
    }

    #[DataProvider('neededDirectories')]
    public function testMissingDirectoryIsReported(string $directory): void
    {
        global $lang;
        rmdir($this->dir . $directory);
        $installer = $this->installer();

        $this->assertFalse($installer->checkPermissions());
        $this->assertSame(
            [sprintf($lang['i_permfail'], "{DOCUMENT_ROOT}/$directory")],
            $installer->getErrors()
        );
    }

    public function testMissingDataDirectoryIsReported(): void
    {
        global $lang;
        \TestUtils::rdelete($this->dir . 'data');
        $installer = $this->installer();

        $this->assertFalse($installer->checkPermissions());
        $this->assertCount(11, $installer->getErrors());
        $this->assertSame(sprintf($lang['i_permfail'], '{DOCUMENT_ROOT}/data'), $installer->getErrors()[0]);
    }

    #[DataProvider('configurationFiles')]
    public function testExistingConfigurationFileIsReported(string $name): void
    {
        global $lang;
        file_put_contents($this->dir . "conf/$name", '# existing');
        $installer = $this->installer();

        $this->assertFalse($installer->checkConfigs());
        $this->assertSame(
            [sprintf($lang['i_confexists'], "{DOCUMENT_ROOT}/conf/$name")],
            $installer->getErrors()
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function configurationFiles(): array
    {
        return ['settings' => ['local.php'], 'users' => ['users.auth.php'], 'permissions' => ['acl.auth.php']];
    }

    public function testEmptyConfigurationIsFine(): void
    {
        file_put_contents($this->dir . 'conf/local.php', '');
        $this->assertTrue($this->installer()->checkConfigs());
    }

    public function testNormalizeData(): void
    {
        $installer = $this->installer();
        $data = $installer->normalizeData(['title' => ['x'], 'superuser' => 'ADMIN', 'policy' => 2], false);

        $this->assertSame('', $data['title']);
        $this->assertSame('admin', $data['superuser']);
        $this->assertSame('2', $data['policy']);
        $this->assertSame('1', $data['acl'], 'on by default');
        $this->assertSame('0', $installer->normalizeData([], true)['acl'], 'unticked');
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidData(): array
    {
        return [
            'no title' => [['title' => ''], 'i_wikiname'],
            'no user' => [['superuser' => ''], 'i_superuser'],
            'user that is not an ID' => [['superuser' => 'a b'], 'i_superuser'],
            'no password' => [['password' => ''], 'pass'],
            'other password' => [['confirm' => 'other'], 'passchk'],
            'no name' => [['fullname' => ''], 'fullname'],
            'colon in the name' => [['fullname' => 'a:b'], 'fullname'],
            'no email' => [['email' => ''], 'email'],
            'colon in the email' => [['email' => 'a:b@example.com'], 'email'],
            'email without at sign' => [['email' => 'example.com'], 'email'],
        ];
    }

    /**
     * @param array<string, string> $change
     */
    #[DataProvider('invalidData')]
    public function testInvalidData(array $change, string $label): void
    {
        global $lang;
        $installer = $this->installer();

        $this->assertFalse($installer->checkData($installer->normalizeData($change + self::DATA, true)));
        $this->assertSame([sprintf($lang['i_badval'], $lang[$label])], $installer->getErrors());
    }

    public function testInstallWithAcl(): void
    {
        $this->install(self::DATA);

        $this->assertSame(
            [
                'title' => 'My Wiki',
                'lang' => 'cs',
                'license' => 'cc-by-sa',
                'useacl' => 1,
                'superuser' => '@admin',
                'disableactions' => 'register',
            ],
            $this->localConfig()
        );
        $this->assertStringContainsString("\n*               @ALL          8\n", $this->config('acl.auth.php'));
        $this->assertStringStartsWith("<?php\n", $this->config('plugins.local.php'));
        $files = (string)file_get_contents($this->dir . 'data/dist-files.sha256');
        $this->assertStringContainsString('  install.php', $files);

        $users = explode("\n", trim($this->config('users.auth.php')));
        $user = explode(':', (string)end($users));
        $this->assertTrue((new PassHash())->verify_hash('secret', $user[1]));
        unset($user[1]);
        $this->assertSame(['admin', 'The Admin', 'admin@example.com', 'admin,user'], array_values($user));
    }

    public function testInstallWithoutAcl(): void
    {
        $this->install(['title' => "It's", 'allowreg' => 'on', 'license' => '0']);

        $this->assertSame(['title' => "It's", 'lang' => 'cs', 'license' => '0'], $this->localConfig());
        $this->assertFileDoesNotExist($this->dir . 'conf/users.auth.php');
        $this->assertFileDoesNotExist($this->dir . 'conf/acl.auth.php');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function policies(): array
    {
        return ['public' => ['1', '1'], 'closed' => ['2', '0']];
    }

    #[DataProvider('policies')]
    public function testAclPolicy(string $policy, string $permission): void
    {
        $this->install(['policy' => $policy] + self::DATA);

        $this->assertStringEndsWith(
            "\n*               @ALL          $permission\n*               @user         8\n",
            $this->config('acl.auth.php')
        );
    }

    public function testPresetOptions(): void
    {
        file_put_contents($this->dir . 'install.conf', '$conf["title"] = "preset"; $conf["preset"] = 1;');
        $this->install(['title' => 'My Wiki']);

        $conf = $this->localConfig();
        $this->assertSame(1, $conf['preset']);
        $this->assertSame('My Wiki', $conf['title']);
        $this->assertFileDoesNotExist($this->dir . 'install.conf');
    }

    public function testWriteError(): void
    {
        global $lang;
        mkdir($this->dir . 'conf/users.auth.php', 0700);
        $installer = $this->installer();

        $this->assertFalse($installer->storeData($installer->normalizeData(self::DATA, true), 'en'));
        $this->assertSame(
            [sprintf($lang['i_writeerr'], '{DOCUMENT_ROOT}/conf/users.auth.php')],
            $installer->getErrors()
        );
        $this->assertFileDoesNotExist($this->dir . 'conf/acl.auth.php');
    }
}
