<?php

namespace dokuwiki\plugin\xmlsitemap\test;

use dokuwiki\Action\Exception\FatalException;
use dokuwiki\ActionRouter;
use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\plugin\xmlsitemap\Mapper;
use dokuwiki\TaskRunner;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * The action do=sitemap and the background task
 */
#[Group('plugin_xmlsitemap')]
#[Group('plugins')]
#[Group('bundled_plugins')]
class ActionTest extends DokuWikiTest
{
    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        self::setupDataDir();
        $conf['allowdebug'] = 1;
        $conf['disableactions'] = 'subscribe';
        $conf['sitemap'] = 1;
    }

    private function dispatch(string $action): string
    {
        global $ACT;
        $ACT = $action;
        ActionRouter::getInstance(true);
        return $ACT;
    }

    private function runTasks(): string
    {
        global $INPUT;
        $_REQUEST = ['id' => '', 'debug' => '1'];
        $INPUT = new Input();

        ob_start();
        (new TaskRunner())->run();
        return (string)ob_get_clean();
    }

    /**
     * @return array<string, array{int|string}>
     */
    public static function disabledProvider(): array
    {
        return ['off' => [0], 'not a number' => ['daily']];
    }

    #[DataProvider('disabledProvider')]
    public function testDisabledSetting(int|string $setting): void
    {
        global $conf;
        $conf['sitemap'] = $setting;
        http_response_code(200);

        try {
            $this->dispatch('sitemap');
            $this->fail('No FatalException thrown');
        } catch (FatalException $e) {
            $this->assertSame('Sitemap generation is disabled', $e->getMessage());
            $this->assertSame(404, $e->getCode());
            $this->assertSame(404, http_response_code());
        }
    }

    public function testDisabledAction(): void
    {
        global $conf, $MSG;
        $conf['disableactions'] = 'sitemap';

        $this->assertSame('show', $this->dispatch('sitemap'));
        $this->assertContains('Action disabled: sitemap', array_column((array)$MSG, 'msg'));
    }

    public function testOtherPluginsCanChangeTheAction(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('ACTION_ACT_PREPROCESS', 'BEFORE', null, static function (Event $event) {
            $event->data = 'login';
        });

        $this->assertSame('login', $this->dispatch('sitemap'));
    }

    public function testOtherPluginsCanTakeOverTheAction(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('ACTION_ACT_PREPROCESS', 'BEFORE', null, static function (Event $event) {
            $event->preventDefault();
        });

        $this->assertSame('sitemap', $this->dispatch('sitemap'));
        $this->assertFileDoesNotExist(Mapper::getFilePath());
    }

    public function testBackgroundTask(): void
    {
        global $EVENT_HANDLER;
        $otherTasks = 0;
        $EVENT_HANDLER->register_hook('INDEXER_TASKS_RUN', 'AFTER', null, static function () use (&$otherTasks) {
            $otherTasks++;
        });

        $output = $this->runTasks();
        $this->assertStringEndsWith('runSitemapper(): started' . NL . 'runSitemapper(): finished' . NL, $output);
        $this->assertFileExists(Mapper::getFilePath());
        $this->assertSame(0, $otherTasks);

        // nothing to do, the next task gets its turn
        $this->runTasks();
        $this->assertSame(1, $otherTasks);
    }
}
