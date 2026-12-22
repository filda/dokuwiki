<?php

/**
 * Table spans and alignment, link attributes and search highlighting of Doku_Renderer_xhtml
 */
class XhtmlRendererDetailsTest extends DokuWikiTest
{
    public function setUp(): void
    {
        parent::setUp();
        global $ID;
        $ID = 'ns:page';
    }

    private function render(string $text): string
    {
        return (string)p_render('xhtml', p_get_instructions($text), $info);
    }

    public function testTableSpansAndHeaderAlignment(): void
    {
        $html = $this->render("^ a ^^ b ^\n^  hc^ x ^ y ^\n| 1 | 2 | 3 |\n| :::| 4 | 5 |\n| 6 || 7 |");

        $this->assertStringContainsString(
            "\t<thead>\n\t" . '<tr class="row0">' . "\n\t\t"
            // the column after a spanned header counts the spanned columns
            . '<th class="col0" colspan="2"> a </th><th class="col2"> b </th>' . "\n\t</tr>\n\t"
            . '<tr class="row1">' . "\n\t\t"
            . '<th class="col0 rightalign">  hc</th><th class="col1"> x </th><th class="col2"> y </th>'
            . "\n\t</tr>\n\t</thead>\n\t<tbody>\n\t"
            . '<tr class="row2">' . "\n\t\t"
            . '<td class="col0" rowspan="2"> 1 </td><td class="col1"> 2 </td><td class="col2"> 3 </td>'
            . "\n\t</tr>\n\t"
            . '<tr class="row3">' . "\n\t\t" . '<td class="col0"> 4 </td><td class="col1"> 5 </td>'
            . "\n\t</tr>\n\t"
            . '<tr class="row4">' . "\n\t\t" . '<td class="col0" colspan="2"> 6 </td><td class="col2"> 7 </td>'
            . "\n\t</tr>\n\t</tbody>\n</table></div>\n",
            $html
        );
    }

    public function testExternalLinkInNewWindow(): void
    {
        global $conf;
        $conf['target']['extern'] = '_blank';

        $this->assertSame(
            "\n<p>\n"
            . '<a href="https://example.com" class="urlextern" target="_blank" title="https://example.com"'
            . ' rel="ugc nofollow noopener">X</a>'
            . "\n</p>\n",
            $this->render('[[https://example.com|X]]')
        );
    }

    public function testUppercaseSchemeIsAllowed(): void
    {
        $this->assertStringContainsString(
            '<a href="HTTPS://example.com" class="urlextern"',
            $this->render('[[HTTPS://example.com|X]]')
        );
    }

    public function testSearchHighlightParameters(): void
    {
        global $conf;
        $renderer = new Doku_Renderer_xhtml();

        $renderer->internallink('wiki:syntax', 'S', ['a b', 'c']);
        $renderer->internallink('wiki:syntax', 'S', 'one two');
        $conf['userewrite'] = 1;
        // with useslash off, rewritten ids get ';' instead of ':' on Windows
        $conf['useslash'] = 1;
        $renderer->internallink('wiki:syntax', 'S', ['a']);

        $link = static fn(string $url) => '<a href="' . $url . '" class="wikilink1" title="wiki:syntax"'
            . ' data-wiki-id="wiki:syntax">S</a>';
        $this->assertSame(
            $link('/doku.php?id=wiki:syntax&amp;s[]=a%20b&amp;s[]=c')
            . $link('/doku.php?id=wiki:syntax&amp;s=one%20two')
            . $link('/wiki/syntax?s[]=a'),
            $renderer->doc
        );
    }

    public function testUnlinkedMediaIsAppendedToTheDocument(): void
    {
        $renderer = new Doku_Renderer_xhtml();
        $renderer->doc = 'before ';

        $renderer->internalmedia('wiki:dokuwiki-128.png', 'A & B', null, null, null, null, 'nolink');
        $renderer->externalmedia('https://example.com/a.png', null, null, null, null, null, 'nolink');

        $this->assertSame(
            'before '
            . '<img src="' . ml('wiki:dokuwiki-128.png') . '" class="media" loading="lazy" title="A &amp; B"'
            . ' alt="A &amp; B" />'
            . '<img src="' . ml('https://example.com/a.png') . '" class="media" loading="lazy" alt="" />',
            $renderer->doc
        );
    }

    public function testLinkOnlyMediaNames(): void
    {
        $renderer = new Doku_Renderer_xhtml();

        // without a title the file name is shown
        $this->assertStringEndsWith(
            '>dokuwiki-128.png</a>',
            (string)$renderer->internalmedia('wiki:dokuwiki-128.png', null, null, null, null, null, 'linkonly', true)
        );
        $this->assertStringEndsWith(
            '>kind_zu_katze.ogv</a>',
            (string)$renderer->internalmedia('wiki:kind_zu_katze.ogv', null, null, null, null, null, 'linkonly', true)
        );
        $this->assertStringEndsWith(
            '>Vid</a>',
            (string)$renderer->internalmedia('wiki:kind_zu_katze.ogv', 'Vid', null, null, null, null, 'linkonly', true)
        );
    }

    public function testImageAsLinkTitleIsResolvedWithoutHash(): void
    {
        global $ID;
        $ID = 'wiki:page';

        $html = $this->render('[[wiki:syntax|{{dokuwiki-128.png#frag|Logo}}]]');

        $this->assertStringContainsString(
            '<img src="' . ml('wiki:dokuwiki-128.png') . '" class="media" loading="lazy" title="Logo" alt="Logo" />',
            $html
        );
    }
}
