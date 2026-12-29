<?php

namespace dokuwiki\test\Media;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\Media\MediaManager;
use dokuwiki\Search\Indexer;
use dokuwiki\test\mock\AuthRecordingPlugin;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class MediaManagerTest extends DokuWikiTest
{
    private const IMAGE = 'mm:sub:image.jpg';

    public function setUp(): void
    {
        parent::setUp();
        global $auth, $conf, $AUTH_ACL, $USERINFO, $MSG, $INFO, $NS, $IMG, $DEL, $JUMPTO, $REV;

        $auth = new AuthRecordingPlugin();
        $conf['useacl'] = 1;
        $conf['mediarevisions'] = 1;
        $conf['refcheck'] = 0;
        $AUTH_ACL = ["*\t@ALL\t1", "private:*\t@ALL\t0", "mm:*\t@user\t16"];
        $_SERVER['REMOTE_USER'] = 'jane';
        $USERINFO = $auth->getUserData('jane');
        $_FILES = [];
        $MSG = [];
        $INFO = $NS = $IMG = $DEL = $JUMPTO = $REV = null;

        io_makeFileDir(mediaFN(self::IMAGE));
        copy(mediaFN('wiki:exif-orient-6.jpg'), mediaFN(self::IMAGE));
    }

    protected function tearDown(): void
    {
        $_FILES = [];
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $request
     */
    private function handle(array $request, bool $fullscreen = false): ?int
    {
        $_GET = [];
        $_POST = $request + ['sectok' => getSecurityToken()];
        $_REQUEST = $_POST;
        $GLOBALS['INPUT'] = new Input();
        return (new MediaManager($GLOBALS['INPUT'], $fullscreen))->handle();
    }

    /**
     * @return string[]
     */
    private function messages(): array
    {
        global $MSG;
        return array_column($MSG, 'msg');
    }

    /**
     * @return array<string, array{array<string, string>, string|false, string|null}>
     */
    public static function selections(): array
    {
        return [
            'nothing' => [[], '', null],
            'namespace' => [['ns' => 'MM:Sub'], 'mm:sub', null],
            'edit' => [['edit' => self::IMAGE, 'ns' => 'other'], 'mm:sub', self::IMAGE],
            'img' => [['img' => self::IMAGE], 'mm:sub', self::IMAGE],
            'edit before img' => [['img' => 'a:b.png', 'edit' => self::IMAGE], 'mm:sub', self::IMAGE],
            'root' => [['img' => 'b.png'], false, 'b.png'],
        ];
    }

    /**
     * @param array<string, string> $request
     */
    #[DataProvider('selections')]
    public function testSelection(array $request, string|false $namespace, ?string $image): void
    {
        global $NS, $IMG, $INFO;
        $this->handle($request);

        $this->assertSame($namespace, $NS);
        $this->assertSame($image, $IMG);
        $this->assertSame($image, $INFO['image']);
    }

    public function testPermissionOfTheNamespace(): void
    {
        $this->assertSame(AUTH_READ, $this->handle([]));
        $this->assertSame(AUTH_DELETE, $this->handle(['ns' => 'mm']));
    }

    public function testPopupIsDenied(): void
    {
        global $lang;
        $this->expectOutputString($lang['accessdenied']);

        $this->assertNull($this->handle(['ns' => 'private']));
        $this->assertSame(403, http_response_code());
    }

    public function testFullscreenShowsTheErrorItself(): void
    {
        $this->expectOutputString('');

        $this->assertSame(AUTH_NONE, $this->handle(['ns' => 'private'], true));
    }

    public function testPassedMessagesAreEscaped(): void
    {
        $this->handle(['msg1' => '<b>good</b>', 'err' => 'bad']);

        $this->assertSame(['&lt;b&gt;good&lt;/b&gt;', 'bad'], $this->messages());
    }

    public function testEvent(): void
    {
        global $EVENT_HANDLER;
        $namespaces = [];
        $EVENT_HANDLER->register_hook(
            'MEDIAMANAGER_STARTED',
            'BEFORE',
            null,
            static function (Event $event) use (&$namespaces): void {
                $namespaces[] = $GLOBALS['NS'];
            }
        );
        $this->handle(['ns' => 'mm']);

        $this->assertSame(['mm'], $namespaces);
    }

    public function testUploadIsTooLarge(): void
    {
        global $lang;
        $_FILES['upload'] = ['error' => UPLOAD_ERR_INI_SIZE, 'tmp_name' => ''];
        $this->handle(['ns' => 'mm']);

        $limit = filesize_h(php_to_byte((string)ini_get('upload_max_filesize')));
        $this->assertSame([sprintf($lang['uploadsize'], $limit)], $this->messages());
        $this->assertArrayNotHasKey('upload', $_FILES);
    }

    public function testUploadFailed(): void
    {
        global $lang;
        $_FILES['upload'] = ['error' => UPLOAD_ERR_PARTIAL, 'tmp_name' => ''];
        $this->handle(['ns' => 'mm']);

        $this->assertSame([$lang['uploadfail'] . ' (3)'], $this->messages());
    }

    public function testUpload(): void
    {
        global $EVENT_HANDLER, $NS, $JUMPTO;
        $EVENT_HANDLER->register_hook('MEDIA_UPLOAD_FINISH', 'BEFORE', null, static function (Event $event): void {
            self::assertIsArray($event->data);
            $event->preventDefault();
            $event->result = $event->data[2];
        });
        $_FILES['upload'] = ['error' => 0, 'tmp_name' => mediaFN(self::IMAGE), 'name' => 'new.jpg'];
        $this->handle(['ns' => 'mm', 'mediaid' => 'deeper:new.jpg']);

        $this->assertSame('mm:deeper:new.jpg', $JUMPTO);
        $this->assertSame('mm:deeper', $NS);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function saves(): array
    {
        return [
            'popup' => [['do' => ['save' => '1']]],
            'fullscreen button' => [['mediado' => ['save' => '1']]],
            'fullscreen' => [['mediado' => 'save']],
        ];
    }

    /**
     * @param array<string, mixed> $request
     */
    #[DataProvider('saves')]
    public function testSaveMeta(array $request): void
    {
        global $JUMPTO;
        $this->handle($request + ['img' => self::IMAGE, 'meta' => ['Exif.ImageDescription' => 'My title']]);

        $this->assertSame(self::IMAGE, $JUMPTO);
        $this->assertSame('My title', (new \JpegMeta(mediaFN(self::IMAGE)))->getField('Exif.ImageDescription'));
    }

    public function testRestore(): void
    {
        global $JUMPTO, $REV;
        $old = 1600000000;
        io_makeFileDir(mediaFN(self::IMAGE, $old));
        $content = file_get_contents(mediaFN(self::IMAGE)) . 'old';
        file_put_contents(mediaFN(self::IMAGE, $old), $content);
        $this->handle(['image' => self::IMAGE, 'rev' => (string)$old, 'mediado' => 'restore']);

        $this->assertSame($old, $REV);
        $this->assertSame(self::IMAGE, $JUMPTO);
        $this->assertStringEqualsFile(mediaFN(self::IMAGE), $content);
    }

    public function testNoRevisions(): void
    {
        global $conf, $REV, $JUMPTO;
        $conf['mediarevisions'] = 0;
        $this->handle(['image' => self::IMAGE, 'rev' => '1600000000', 'mediado' => 'restore']);

        $this->assertNull($REV);
        $this->assertNull($JUMPTO);
    }

    public function testDelete(): void
    {
        global $lang;
        copy(mediaFN(self::IMAGE), mediaFN('mm:sub:other.jpg'));
        $this->handle(['delete' => self::IMAGE]);

        $this->assertFileDoesNotExist(mediaFN(self::IMAGE));
        $this->assertSame([sprintf($lang['deletesucc'], 'image.jpg')], $this->messages());
    }

    public function testDeleteNeedsTheSecurityToken(): void
    {
        global $lang;
        $this->handle(['delete' => self::IMAGE, 'sectok' => 'wrong']);

        $this->assertFileExists(mediaFN(self::IMAGE));
        $this->assertContains(sprintf($lang['deletefail'], 'image.jpg'), $this->messages());
    }

    public function testDeleteUsedFile(): void
    {
        global $conf, $lang;
        $conf['refcheck'] = 1;
        saveWikiText('mm:page', '{{' . self::IMAGE . '}}', 'created');
        (new Indexer())->addPage('mm:page');
        $this->handle(['delete' => self::IMAGE]);

        $this->assertFileExists(mediaFN(self::IMAGE));
        $this->assertSame([sprintf($lang['mediainuse'], 'image.jpg')], $this->messages());
    }
}
