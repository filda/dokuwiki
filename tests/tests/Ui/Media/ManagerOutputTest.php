<?php

namespace dokuwiki\test\Ui\Media;

use dokuwiki\Input\Input;
use dokuwiki\Ui\Media\DisplaySettings;
use dokuwiki\Ui\Media\FileList;
use dokuwiki\Ui\Media\ManagerForms;
use dokuwiki\Ui\Media\ManagerUrl;
use dokuwiki\Ui\Media\NamespaceTree;
use dokuwiki\Ui\Media\TabLinks;
use DokuWikiTest;

/**
 * The classes of the media manager use the values from their constructors, not the global ones
 */
class ManagerOutputTest extends DokuWikiTest
{
    private Input $input;

    private ManagerUrl $url;

    public function setUp(): void
    {
        parent::setUp();
        global $ID, $conf;
        $ID = 'global:page';
        $conf['mediarevisions'] = 1;

        $this->input = new Input();
        $this->input->set('ns', 'own');
        $this->url = new ManagerUrl($this->input, 'own:page');
    }

    /**
     * @param callable(): mixed $function
     */
    private function capture(callable $function): string
    {
        ob_start();
        $function();
        return (string)ob_get_clean();
    }

    private function directory(): string
    {
        $dir = (string)io_mktmpdir();
        mkdir($dir . '/own/inner', 0777, true);
        touch($dir . '/own/only_here.txt');
        return $dir;
    }

    public function testUrl(): void
    {
        $this->assertSame(wl('own:page', ['do' => 'media', 'ns' => 'own'], false, '&'), $this->url->get([], '&'));
    }

    public function testDisplaySettings(): void
    {
        $this->input->set('sort', 'date');
        $this->input->set('list', 'rows');
        $settings = new DisplaySettings($this->input);

        $this->assertSame('date', $settings->getSortType());
        $this->assertSame('rows', $settings->getListType());
    }

    public function testWithoutRevisionsThereIsNoHistoryAndNoUpdate(): void
    {
        $tabs = $this->capture(fn() => (new TabLinks($this->url, false))->showDetails('own:file.png'));
        $forms = new ManagerForms($this->input, $this->url, false);
        $buttons = $this->capture(fn() => $forms->showPreviewButtons('own:file.png', AUTH_UPLOAD));

        $this->assertStringContainsString('tab_details=view', $tabs);
        $this->assertStringNotContainsString('tab_details=history', $tabs);
        $this->assertSame('<ul class="actions"></ul>', $buttons);
    }

    public function testListAndSearchInTheGivenDirectory(): void
    {
        foreach (['only_here', 'global_only_here'] as $name) {
            io_saveFile(mediaFN("own:$name.txt"), 'text');
        }
        $forms = new ManagerForms($this->input, $this->url, true);
        $list = new FileList($this->directory(), $forms, new DisplaySettings($this->input));

        $shown = $this->capture(fn() => $list->show('own', AUTH_READ, '', true));
        $found = $this->capture(fn() => $list->search('only_here', 'own', AUTH_READ, true));

        $this->assertStringContainsString('own:only_here.txt', $shown);
        $this->assertStringContainsString('only_here.txt', $found);
        $this->assertStringNotContainsString('global_only_here', $shown . $found);
    }

    public function testTreeOfTheGivenDirectoryAndPage(): void
    {
        $this->input->set('do', 'media');
        $tree = new NamespaceTree($this->input, $this->directory(), 'own:page', $this->url);

        $html = $this->capture(fn() => $tree->show(''));
        $this->assertStringContainsString('>own</a>', $html);
        $this->assertStringContainsString('>inner</a>', $html);
        $this->assertStringContainsString('tab_files=files', $tree->getItem(['id' => 'own:inner']));
    }
}
