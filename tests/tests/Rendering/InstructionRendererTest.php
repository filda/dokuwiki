<?php

namespace dokuwiki\test\Rendering;

use Doku_Renderer_xhtml;
use dokuwiki\Extension\Event;
use dokuwiki\Rendering\InstructionRenderer;
use DokuWikiTest;

class InstructionRendererTest extends DokuWikiTest
{
    public function testRender(): void
    {
        $renderer = new Doku_Renderer_xhtml();
        $renderer->doc = 'from an earlier page';

        $html = (new InstructionRenderer($renderer))->render('xhtml', [
            ['document_start', [], 0],
            ['cdata', ['a<b'], 0],
            ['unknown_method', [], 0],
            ['linebreak', null, 0],
            ['document_end', [], 0],
        ], 1000000000);

        $this->assertSame("a&lt;b<br/>\n", $html);
        $this->assertSame('1000000000', (string)$renderer->date_at);
        $this->assertNotEmpty($renderer->smileys);
        $this->assertNotEmpty($renderer->interwiki);
    }

    public function testHandlersChangeTheOutput(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook(
            'RENDERER_CONTENT_POSTPROCESS',
            'BEFORE',
            null,
            static function (Event $event): void {
                /** @var array{string, string} $data */
                $data = &$event->data;
                $data[1] = $data[0] . ':' . $data[1];
            }
        );

        $html = (new InstructionRenderer(new Doku_Renderer_xhtml()))->render('xhtml', [['cdata', ['x'], 0]]);

        $this->assertSame('xhtml:x', $html);
    }
}
