<?php

namespace dokuwiki\test\Config;

use dokuwiki\Config\ConfigCascade;
use DokuWikiTest;

class ConfigCascadeTest extends DokuWikiTest
{
    private string $dir;
    private ConfigCascade $cascade;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = TMP_DIR . '/cascade/';
        io_mkdir_p($this->dir);
        file_put_contents($this->dir . 'default', 'd');
        file_put_contents($this->dir . 'plugin', 'x');
        file_put_contents($this->dir . 'protected', 'p');

        $this->cascade = new ConfigCascade([
            'test' => [
                'protected' => [$this->dir . 'protected'],
                'local' => [$this->dir . 'missing'],
                'other' => [$this->dir . 'other'],
                'default' => [$this->dir . 'default', $this->dir . 'plugin'],
            ],
            'part' => ['default' => [], 'local' => [$this->dir . 'default']],
            'none' => [],
        ]);
    }

    protected function tearDown(): void
    {
        io_rmdir($this->dir, true);
        parent::tearDown();
    }

    public function testGetFiles(): void
    {
        $this->assertSame(
            [$this->dir . 'default', $this->dir . 'plugin', $this->dir . 'missing', $this->dir . 'protected'],
            $this->cascade->getFiles('test')
        );
        $this->assertSame([$this->dir . 'default'], $this->cascade->getFiles('part'));
        $this->assertSame([], $this->cascade->getFiles('none'));
    }

    public function testRetrieve(): void
    {
        $read = static fn(string $file, string $suffix = ''): array => [
            'last' => basename($file),
            file_get_contents($file) . $suffix,
        ];

        $this->assertSame(['last' => 'protected', 'd', 'x', 'p'], $this->cascade->retrieve('test', $read));
        $this->assertSame(
            ['last' => 'protected', 'd!', 'x!', 'p!'],
            $this->cascade->retrieve('test', $read, ['!'])
        );
        $this->assertSame([], $this->cascade->retrieve('none', $read));
    }

    public function testRetrieveWithCombine(): void
    {
        $this->assertSame(
            ['protected', 'plugin', 'default'],
            $this->cascade->retrieve(
                'test',
                static fn(string $file): array => [basename($file)],
                [],
                static fn(array $combined, array $new): array => [...$new, ...$combined]
            )
        );
    }

    public function testMissingType(): void
    {
        $errors = [];
        set_error_handler(static function (int $level, string $message) use (&$errors): bool {
            $errors[] = [$level, $message];
            return true;
        });
        try {
            $this->assertSame([], $this->cascade->getFiles('nope'));
            $this->assertSame([], $this->cascade->retrieve('nope', static fn(string $file): array => [$file]));
        } finally {
            restore_error_handler();
        }

        $error = [E_USER_WARNING, 'Missing config cascade for "nope"'];
        $this->assertSame([$error, $error], $errors);
    }

    public function testFromConfig(): void
    {
        global $config_cascade;
        $config_cascade['cascadetest'] = ['local' => ['/some/file']];

        $this->assertSame(['/some/file'], ConfigCascade::fromConfig()->getFiles('cascadetest'));
    }
}
