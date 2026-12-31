<?php

namespace dokuwiki\test\Media;

use dokuwiki\ChangeLog\MediaChangeLog;
use dokuwiki\Input\Input;
use dokuwiki\Media\ContentCheck;
use dokuwiki\Media\ImageDownload;
use dokuwiki\Media\ImageModifier;
use dokuwiki\Media\MediaFiles;
use dokuwiki\Media\MediaSaver;
use dokuwiki\Media\MediaUpload;
use dokuwiki\Search\Indexer;
use dokuwiki\test\mock\AuthRecordingPlugin;
use DokuWikiTest;

/**
 * The classes for media files use the settings from their constructors, not the global ones
 */
class MediaFilesTest extends DokuWikiTest
{
    private const ID = 'saver:page.vtt';

    public function setUp(): void
    {
        parent::setUp();
        global $auth, $conf, $AUTH_ACL, $USERINFO, $REV;
        $auth = new AuthRecordingPlugin();
        $conf['mediarevisions'] = 1;
        $conf['iexssprotect'] = 1;
        $conf['refcheck'] = 1;
        $conf['fetchsize'] = 1024;
        $AUTH_ACL = ["*\t@ALL\t16"];
        $_SERVER['REMOTE_USER'] = 'jane';
        $USERINFO = $auth->getUserData('jane');
        $REV = '';
    }

    private function saver(bool $keepRevisions, int $restoredRevision = 0): MediaSaver
    {
        return new MediaSaver(new ContentCheck(false), $keepRevisions, 0604, '', $restoredRevision);
    }

    /**
     * @return array{name: string}
     */
    private function html(): array
    {
        $file = io_mktmpdir() . '/page';
        file_put_contents($file, '<html>');
        return ['name' => $file];
    }

    private function assertPermissions(int $expected, string $file): void
    {
        clearstatcache();
        // Windows only knows read-only files
        if (!isWindows()) {
            $this->assertSame(decoct($expected), decoct((int)fileperms($file) & 0777));
        }
    }

    public function testSaver(): void
    {
        $saver = $this->saver(false, 1_700_000_000);

        $this->assertSame(self::ID, $saver->save($this->html(), self::ID, false, AUTH_UPLOAD, 'copy'));
        $this->assertPermissions(0604, mediaFN(self::ID));
        $change = (new MediaChangeLog(self::ID))->getRevisionInfo((int)filemtime(mediaFN(self::ID)));
        $this->assertIsArray($change);
        $this->assertSame(DOKU_CHANGE_TYPE_REVERT, $change['type']);
        $this->assertSame('1700000000', $change['extra']);

        $this->assertIsArray($saver->save($this->html(), self::ID, true, AUTH_UPLOAD, 'copy'));
        $revision = $saver->saveOldRevision(self::ID);
        $this->assertFileDoesNotExist(mediaFN(self::ID, $revision));
    }

    public function testUpload(): void
    {
        $_GET = ['qqfile' => 'own.vtt'];
        $_REQUEST = ['sectok' => getSecurityToken()];
        unset($_SERVER['CONTENT_LENGTH']);
        $upload = new MediaUpload(new Input(), $this->saver(true));

        $this->assertSame('saver:own.vtt', $upload->uploadXhr('saver'));
        $this->assertPermissions(0604, mediaFN('saver:own.vtt'));
    }

    public function testFiles(): void
    {
        $files = new MediaFiles($this->saver(true), false, false, 0);
        saveWikiText('saver:reference', '{{saver:used.png}}', 'created');
        (new Indexer())->addPage('saver:reference');
        $this->assertSame(['saver:reference'], media_inuse('saver:used.png'));

        $this->assertFalse($files->getReferences('saver:used.png'));

        $id = 'saver:restored.vtt';
        io_saveFile(mediaFN($id), 'new');
        io_saveFile(mediaFN($id, 1_700_000_000), 'old');
        $this->assertFalse($files->restore($id, 1_700_000_000));
        $this->assertStringEqualsFile(mediaFN($id), 'new');
    }

    public function testImages(): void
    {
        $this->assertFalse((new ImageDownload(0, 0))->get('http://localhost/image.png', 'png', -1));

        $image = (new ImageModifier(70, '', 0604))->crop(mediaFN('wiki:dokuwiki-128.png'), 'png', 17, 13);
        $this->assertPermissions(0604, $image);
    }
}
