<?php

namespace dokuwiki\test\inc;

use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Names of the actions as they come from the request
 */
class ActionCleanTest extends DokuWikiTest
{
    /**
     * @return array<string, array{mixed, string}>
     */
    public static function provideActions(): array
    {
        return [
            'known action' => ['edit', 'edit'],
            'unknown action' => ['foo_bar', 'foo_bar'],
            'upper case' => ['EDIT', 'edit'],
            'bad characters' => ['../ed-it "<b>"', 'editb'],
            'digits without zero' => ['plugin120', 'plugin12'],
            'letters beyond ASCII' => ['žedit', 'edit'],
            'button' => [['save' => 'Save'], 'save'],
            'button with bad characters' => [['Pre<view>' => ''], 'preview'],
            'first of several buttons' => [['preview' => 'Preview', 'save' => 'Save'], 'preview'],
            'list' => [['save'], 'show'],
            'nothing' => [null, 'show'],
            'empty list' => [[], 'show'],
            'object' => [new \stdClass(), 'show'],
            'empty' => ['', 'show'],
            'only bad characters' => ['-/0', 'show'],
            'number' => [12, '12'],
            'false' => [false, 'show'],
            'old name of the HTML export' => ['export_html', 'export_xhtml'],
            'old name of the export of the body' => ['export_htmlbody', 'export_xhtmlbody'],
            'old name in upper case' => ['EXPORT_HTML', 'export_xhtml'],
            'other export' => ['export_raw', 'export_raw'],
        ];
    }

    #[DataProvider('provideActions')]
    public function testClean(mixed $action, string $expected): void
    {
        $this->assertSame($expected, act_clean($action));
    }
}
