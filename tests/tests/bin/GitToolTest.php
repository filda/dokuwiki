<?php

namespace dokuwiki\test\bin;

use dokuwiki\plugin\extension\Repository;
use dokuwiki\test\mock\CliScript;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\RequiresOperatingSystemFamily;

/**
 * Runs bin/gittool.php with a stand-in for git that only records its arguments
 */
#[RequiresOperatingSystemFamily('Linux')]
class GitToolTest extends DokuWikiTest
{
    private string $binDir;

    public function setUp(): void
    {
        parent::setUp();
        $this->binDir = self::getTmpDir() . '/gittool';
        mkdir($this->binDir);
        file_put_contents($this->binDir . '/git', "#!/bin/sh\nprintf '%s\\n' \"\$@\" >> \"\$GIT_LOG\"\nexit 1\n");
        chmod($this->binDir . '/git', 0755);
        // the script runs in its own process and reads the plugin configuration of the test wiki
        file_put_contents($this->protectedConfig(), "<?php\n\$plugins['extension'] = 1;\n");
    }

    protected function tearDown(): void
    {
        unlink($this->protectedConfig());
        \TestUtils::rdelete($this->binDir);
        parent::tearDown();
    }

    private function protectedConfig(): string
    {
        return self::getTmpDir() . '/conf/plugins.protected.php';
    }

    public function testCloneQuotesArguments(): void
    {
        self::callInaccessibleMethod(Repository::getInstance(), 'storeCache', ['dwtestgit', [
            'plugin' => 'dwtestgit',
            'sourcerepo' => 'https://github.com/user/repo with spaces',
        ]]);

        $root = dirname(__DIR__, 3);
        $result = new CliScript($root . '/bin/gittool.php', self::getTmpDir(), ['clone', 'dwtestgit'], [
            'PATH' => $this->binDir . PATH_SEPARATOR . getenv('PATH'),
            'GIT_LOG' => $this->binDir . '/log',
        ]);

        $this->assertStringContainsString('cloning of dwtestgit failed', $result->output);
        $this->assertSame(
            [
                'clone',
                'git@github.com:user/repo with spaces.git',
                $root . '/lib/plugins/dwtestgit',
                'clone',
                'https://github.com/user/repo with spaces.git',
                $root . '/lib/plugins/dwtestgit',
            ],
            file($this->binDir . '/log', FILE_IGNORE_NEW_LINES)
        );
    }
}
