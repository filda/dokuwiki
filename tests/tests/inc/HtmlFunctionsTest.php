<?php

use dokuwiki\Extension\Event;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Functions of inc/html.php and the messages of inc/infoutils.php
 */
class HtmlFunctionsTest extends DokuWikiTest
{
    private const SECTION = 'a<!-- EDIT{"target":"SECTION","name":"My &amp; Title","secid":1,"hid":"My_Title",'
        . '"range":"1-10"} -->b';

    public function setUp(): void
    {
        parent::setUp();
        global $conf, $ID, $INFO;
        $ID = 'ns:page';
        $INFO = ['writable' => true, 'rev' => '', 'lastmod' => 123];
        $conf['userewrite'] = 0;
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

    public function testSectionButtonOfAWritablePage(): void
    {
        $html = html_secedit(self::SECTION);

        $this->assertStringStartsWith('a<div class="secedit editbutton_section editbutton_1"><form', $html);
        $this->assertStringEndsWith('</form></div>b', $html);
        $fields = [
            'do' => 'edit', 'rev' => '123', 'summary' => '[My &amp; Title] ', 'target' => 'section',
            'hid' => 'my_title', 'range' => '1-10', 'id' => 'ns:page',
        ];
        foreach ($fields as $name => $value) {
            $this->assertStringContainsString("<input type=\"hidden\" name=\"$name\" value=\"$value\" />", $html);
        }
        $this->assertStringContainsString('title="My &amp; Title"', $html);
    }

    public function testNoSectionButtons(): void
    {
        global $INFO;

        $this->assertSame('ab', html_secedit(self::SECTION, false));

        $INFO['rev'] = 5;
        $this->assertSame('ab', html_secedit(self::SECTION), 'old revision');

        $INFO = ['writable' => false, 'rev' => ''];
        $this->assertSame('ab', html_secedit(self::SECTION), 'not writable');
    }

    public function testInvalidSectionButtonsAreRemoved(): void
    {
        $this->assertSame('ab', html_secedit('a<!-- EDIT{broken} -->b'));
        $this->assertSame('ab', html_secedit('a<!-- EDIT{"target":"table","secid":1} -->b'), 'no name');
    }

    public function testPluginsCanChangeTheSectionButton(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('HTML_SECEDIT_BUTTON', 'BEFORE', null, function (Event $event): void {
            /** @var array{name: string} $data */
            $data = &$event->data;
            $data['name'] = 'Changed';
        });

        $this->assertStringContainsString('title="Changed"', html_secedit(self::SECTION));
    }

    /**
     * @return array<string, array{int, string, bool}>
     */
    public static function rewriteProvider(): array
    {
        return [
            'no rewrite' => [0, DOKU_SCRIPT, true],
            '.htaccess rewrite' => [1, '{id}', false],
            'internal rewrite' => [2, DOKU_SCRIPT . '/{id}', false],
        ];
    }

    #[DataProvider('rewriteProvider')]
    public function testButtonAddress(int $rewrite, string $script, bool $withId): void
    {
        global $conf;
        $conf['userewrite'] = $rewrite;
        $script = str_replace('{id}', idfilter('ns:page', false), $script);

        $html = html_btn('edit', 'ns:page', '', ['do' => 'edit']);

        $this->assertStringContainsString('method="get" action="' . DOKU_BASE . $script . '"', $html);
        $this->assertSame($withId, str_contains($html, 'name="id"'));
    }

    public function testButtonWithAccessKeyAndIcon(): void
    {
        global $lang;
        $svg = DOKU_INC . 'lib/images/menu/00-default_checkbox-blank-circle-outline.svg';

        $plain = html_btn('edit', 'ns:page', 'e', []);
        $this->assertStringContainsString(
            '<button type="submit" accesskey="e" title="' . $lang['btn_edit'] . ' [E]">' . $lang['btn_edit'] . '<',
            $plain
        );

        $icon = html_btn('own', 'ns:page', '', [], 'post', 'A "tip"', 'Label', $svg);
        $this->assertStringContainsString('<form class="button btn_own" method="post"', $icon);
        $this->assertStringContainsString(
            '<button type="submit" title="A &quot;tip&quot;"><span>Label</span>' . inlineSVG($svg) . '</button>',
            $icon
        );
    }

    public function testHighlightWithoutUsablePhrases(): void
    {
        $this->assertSame('<b>text</b>', html_hilight('<b>text</b>', ''));
        $this->assertSame('<b>text</b>', html_hilight('<b>text</b>', "\xFF"));
    }

    public function testTableOfContents(): void
    {
        global $lang;
        $first = html_mktocitem('first', 'First <1>', 1);
        $this->assertSame(['link' => '#first', 'title' => 'First <1>', 'type' => 'ul', 'level' => 1], $first);

        $toc = html_TOC([$first, ['hid' => 'second', 'title' => 'Second', 'level' => 2]]);

        $this->assertStringContainsString('<h3 class="toggle">' . $lang['toc'] . '</h3>', $toc);
        $this->assertStringContainsString('<a href="#first">First &lt;1&gt;</a>', $toc);
        $this->assertStringContainsString('<a href="#second">Second</a>', $toc);
        $this->assertSame('', html_TOC([]));
    }

    public function testListOfSeveralLevels(): void
    {
        $items = [
            ['level' => 1, 'id' => 'a'], ['level' => 3, 'id' => 'b'], ['level' => 1, 'id' => 'c'],
            ['level' => 1, 'id' => 'd'],
        ];
        $name = static fn(array $item): string => $item['id'];

        $html = html_buildlist($items, 'idx', $name);

        $this->assertSame(
            '<ul class="idx"><li class="level1"><div class="li">a</div><ul class="idx"><li class="clear">'
            . '<ul class="idx"><li class="level3"><div class="li">b</div></li></ul></li></ul></li>'
            . '<li class="level1"><div class="li">c</div></li><li class="level1"><div class="li">d</div></li></ul>',
            str_replace("\n", '', $html)
        );
        $this->assertSame('', html_buildlist([], 'idx', $name));
    }

    public function testListThatStartsDeeperHasNoWrapper(): void
    {
        $items = [['level' => 2, 'id' => 'a']];
        $name = static fn(array $item): string => $item['id'];
        $tag = static fn(array $item): string => '<li class="own">';

        $this->assertSame(
            '<li class="own"><div class="li">a</div></li>',
            trim(html_buildlist($items, 'idx', $name, $tag))
        );
        $this->assertStringContainsString('<ul class="idx">', html_buildlist($items, 'idx', $name, $tag, true));
    }

    public function testTabs(): void
    {
        $tabs = [
            'one' => ['href' => 'a?b&c', 'caption' => 'One'],
            'two' => ['href' => 'd', 'caption' => '<Two>'],
        ];

        $this->assertSame(
            '<ul class="tabs"><li><a href="a?b&amp;c">One</a></li><li><strong>&lt;Two&gt;</strong></li></ul>',
            str_replace("\n", '', $this->capture(fn() => html_tabs($tabs, 'two')))
        );
    }

    public function testMessagesAreShownOnce(): void
    {
        global $INFO, $MSG_shown;
        $INFO['isadmin'] = false;
        $MSG_shown = null;
        unset($GLOBALS['MSG']);
        msg('first <b>', -1);
        msg('second', 1, '12', '/some/file.php');
        msg('first <b>', -1);
        msg('for admins', 0, '', '', MSG_ADMINS_ONLY);
        /** @var array<array{msg: string}> $messages */
        $messages = $GLOBALS['MSG'];
        $this->assertSame(
            ['first <b>', 'second [file.php:12]', 'first <b>', 'for admins'],
            array_column($messages, 'msg')
        );

        $html = $this->capture(fn() => html_msgarea());

        $this->assertSame(
            '<div class="error">first <b></div><div class="success">second [file.php:12]</div>',
            $html
        );
        $this->assertNull($GLOBALS['MSG'] ?? null);
        $this->assertTrue($GLOBALS['MSG_shown']);
        $this->assertSame('', $this->capture(fn() => html_msgarea()));

        $late = $this->capture(fn() => msg('late', 2));
        $GLOBALS['MSG_shown'] = null;
        $this->assertSame('<div class="notify">late</div>', $late);
    }

    public function testPluginsCanSuppressMessages(): void
    {
        global $EVENT_HANDLER, $MSG;
        $MSG = [];
        $EVENT_HANDLER->register_hook('INFOUTIL_MSG_SHOW', 'BEFORE', null, function (Event $event): void {
            $event->preventDefault();
        });

        msg('hidden');

        $this->assertSame([], $MSG);
    }
}
