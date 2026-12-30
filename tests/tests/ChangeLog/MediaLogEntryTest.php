<?php

namespace dokuwiki\test\ChangeLog;

use dokuwiki\ChangeLog\MediaLogEntry;
use DokuWikiTest;

class MediaLogEntryTest extends DokuWikiTest
{
    private function lastLine(string $file): string
    {
        return implode('', array_slice(file($file) ?: [], -1));
    }

    public function testAddWritesToBothChangelogs(): void
    {
        global $conf;

        (new MediaLogEntry('192.0.2.1', 'jane'))
            ->add(1000000000, 'Entry:File.png', DOKU_CHANGE_TYPE_REVERT, 'reverted', 900000000, -5);

        $expected = "1000000000\t192.0.2.1\tR\tentry:file.png\tjane\treverted\t900000000\t-5\n";
        $this->assertSame($expected, $this->lastLine(mediaMetaFN('entry:file.png', '.changes')));
        $this->assertSame($expected, $this->lastLine($conf['media_changelog']));
    }

    public function testDefaults(): void
    {
        $before = time();
        (new MediaLogEntry('192.0.2.1', ''))->add(0, 'entry:default.png');

        $line = $this->lastLine(mediaMetaFN('entry:default.png', '.changes'));
        $this->assertGreaterThanOrEqual($before, (int)$line);
        $this->assertStringEndsWith("\t192.0.2.1\tE\tentry:default.png\t\t\t\t\n", $line);
    }
}
