<?php

namespace dokuwiki\test\Info;

use dokuwiki\Info\Runtime;
use DokuWikiTest;

class RuntimeTest extends DokuWikiTest
{
    private string $root;

    public function setUp(): void
    {
        parent::setUp();
        $this->root = self::getTmpDir() . '/runtime/';
        io_mkdir_p($this->root . 'etc');
        putenv('KUBERNETES_SERVICE_HOST');
    }

    protected function tearDown(): void
    {
        putenv('KUBERNETES_SERVICE_HOST');
        \TestUtils::rdelete($this->root);
        parent::tearDown();
    }

    public function testDistribution(): void
    {
        file_put_contents($this->root . 'etc/os-release', "# comment (1)\nID=debian\nPRETTY_NAME=\"Debian 13\"\n");
        $runtime = new Runtime($this->root);

        $this->assertSame(['ID' => 'debian', 'PRETTY_NAME' => 'Debian 13'], $runtime->getOsRelease());
        $this->assertSame('Debian 13', $runtime->getVersions()['dist']);
    }

    public function testSynology(): void
    {
        file_put_contents($this->root . 'etc/synoinfo.conf', "upnpmodelname=\"DS220+\"\n");
        file_put_contents($this->root . 'etc/VERSION', "productversion=\"7.2\"\n");

        $this->assertSame([
            'NAME' => 'Synology DSM',
            'ID' => 'synology',
            'ID_LIKE' => 'linux',
            'VERSION_ID' => '7.2',
            'VERSION' => '7.2',
            'SYNO_MODEL' => 'DS220+',
            'PRETTY_NAME' => 'Synology DSM 7.2 DS220+',
        ], (new Runtime($this->root))->getOsRelease());
    }

    public function testSynologyWithoutDetails(): void
    {
        file_put_contents($this->root . 'etc/synoinfo.conf', '');
        file_put_contents($this->root . 'etc/VERSION', '');

        $this->assertSame('Synology DSM', (new Runtime($this->root))->getOsRelease()['PRETTY_NAME']);
    }

    public function testUnknownSystem(): void
    {
        $runtime = new Runtime($this->root);

        $this->assertSame([], $runtime->getOsRelease());
        $this->assertSame(['php', 'os', 'sapi'], array_keys($runtime->getVersions()));
    }

    public function testUnreadableSyntax(): void
    {
        file_put_contents($this->root . 'etc/os-release', "NAME=(broken\n");

        $this->assertSame([], (new Runtime($this->root))->getOsRelease());
    }

    public function testContainer(): void
    {
        file_put_contents($this->root . '.dockerenv', '');
        $runtime = new Runtime($this->root);
        $this->assertSame('Docker', $runtime->getVersions()['container']);

        putenv('KUBERNETES_SERVICE_HOST=10.0.0.1');
        $this->assertSame('Kubernetes', $runtime->getVersions()['container']);
    }
}
