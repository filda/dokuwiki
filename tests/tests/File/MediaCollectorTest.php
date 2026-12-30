<?php

namespace dokuwiki\test\File;

use dokuwiki\File\MediaCollector;
use dokuwiki\File\MediaFile;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use JpegMeta;

class MediaCollectorTest extends DokuWikiTest
{
    use MessageCollector;

    private MediaCollector $collector;
    private string $base;

    public function setUp(): void
    {
        global $conf;
        parent::setUp();
        $this->base = $conf['mediadir'];
        $this->collector = new MediaCollector(
            static fn(string $id): int => $id === 'secret:*' ? AUTH_NONE : AUTH_UPLOAD
        );
        io_saveFile($this->base . '/collect/a.txt', 'content');
        io_saveFile($this->base . '/collect/Upper.txt', 'x');
        io_saveFile($this->base . '/secret/b.txt', 'x');
    }

    /**
     * @param array<string, scalar> $opts
     * @return array<array<string, mixed>>
     */
    private function collect(string $file, array $opts = []): array
    {
        $data = [];
        $this->assertFalse($this->collector->media($data, $this->base, $file, 'f', 1, $opts));

        /** @var array<array<string, mixed>> $data */
        $objects = [];
        $this->assertFalse($this->collector->mediaFiles($objects, $this->base, $file, 'f', 1, $opts));
        /** @var MediaFile[] $objects */
        $this->assertSame(
            array_column($data, 'id'),
            array_map(static fn(MediaFile $media): string => $media->getId(), $objects)
        );
        return $data;
    }

    public function testFile(): void
    {
        $path = $this->base . '/collect/a.txt';

        $this->assertSame([[
            'id' => 'collect:a.txt',
            'perm' => AUTH_UPLOAD,
            'file' => 'a.txt',
            'size' => 7,
            'mtime' => filemtime($path),
            'writable' => true,
            'isimg' => false,
            'hash' => '9a0364b9e99bb480dd25e1f0284c8555',
        ]], $this->collect('/collect/a.txt', ['hash' => true]));
    }

    public function testImage(): void
    {
        [$item] = $this->collect('/wiki/dokuwiki-128.png');

        $this->assertTrue($item['isimg']);
        $this->assertInstanceOf(JpegMeta::class, $item['meta']);
        $this->assertArrayNotHasKey('hash', $item);
    }

    public function testAcl(): void
    {
        $this->assertSame([], $this->collect('/secret/b.txt'));
        $this->assertSame([AUTH_NONE], array_column($this->collect('/secret/b.txt', ['skipacl' => true]), 'perm'));
    }

    public function testPattern(): void
    {
        $this->assertCount(1, $this->collect('/collect/a.txt', ['pattern' => '/^collect:a/']));
        $this->assertSame([], $this->collect('/collect/a.txt', ['pattern' => '/^a/']));
        $this->assertSame([], $this->collect('/collect/a.txt', ['pattern' => '/(/']));
    }

    public function testInvalidName(): void
    {
        $this->collectMessages();
        $this->assertSame([], $this->collect('/collect/Upper.txt'));
        $this->assertSame([], $this->messages);

        $this->assertSame([], $this->collect('/collect/Upper.txt', ['showmsg' => true]));
        $message = 'collect:Upper.txt is not a valid file name for DokuWiki - skipped';
        $this->assertSame([$message, $message], $this->messages);
    }

    public function testDirectories(): void
    {
        foreach (['media', 'mediaFiles'] as $method) {
            $data = [];
            $walk = fn(string $dir, array $opts): bool =>
                $this->collector->$method($data, $this->base, $dir, 'd', 1, $opts);

            $this->assertTrue($walk('/a/b/c', []));
            $this->assertTrue($walk('/a', ['depth' => 2]));
            $this->assertFalse($walk('/a/b', ['depth' => 2]));
            $this->assertSame([], $data);
        }
    }

    public function testGlobalFunctions(): void
    {
        global $conf;
        $found = [];
        search($found, $conf['mediadir'], 'search_media', [], 'collect');
        $this->assertSame(['collect:a.txt'], array_column($found, 'id'));

        $objects = [];
        search($objects, $conf['mediadir'], 'search_mediafiles', null, 'collect');
        $this->assertCount(1, $objects);
    }
}
