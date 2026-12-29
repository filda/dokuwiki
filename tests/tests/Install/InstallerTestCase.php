<?php

namespace dokuwiki\test\Install;

use DokuWikiTest;

/**
 * An installation without a configuration in a temporary directory
 */
abstract class InstallerTestCase extends DokuWikiTest
{
    protected const DATA = [
        'title' => 'My Wiki',
        'acl' => 'on',
        'superuser' => 'Admin',
        'fullname' => 'The Admin',
        'email' => 'admin@example.com',
        'password' => 'secret',
        'confirm' => 'secret',
    ];

    protected string $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = self::getTmpDir() . '/install/';
        io_mkdir_p($this->dir . 'conf');
        foreach (
            ['pages', 'attic', 'media', 'media_attic', 'media_meta', 'meta', 'cache', 'locks', 'index', 'tmp'] as $name
        ) {
            io_mkdir_p($this->dir . "data/$name");
        }
        file_put_contents($this->dir . 'install.php', '');
    }

    protected function tearDown(): void
    {
        \TestUtils::rdelete($this->dir);
        parent::tearDown();
    }

    /**
     * @return array<string, string>
     */
    protected function strings(): array
    {
        global $lang;
        return array_filter($lang, is_string(...));
    }

    protected function config(string $name): string
    {
        return (string)file_get_contents($this->dir . "conf/$name");
    }
}
