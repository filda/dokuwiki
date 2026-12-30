<?php

namespace dokuwiki\test\Rendering;

use dokuwiki\Extension\Event;
use dokuwiki\Rendering\InstructionParser;
use DokuWikiTest;

class InstructionParserTest extends DokuWikiTest
{
    /**
     * @param array<mixed> $instructions
     */
    private function hasHeader(array $instructions): bool
    {
        return in_array('header', array_column($instructions, 0), true);
    }

    public function testSyntax(): void
    {
        $this->assertTrue($this->hasHeader((new InstructionParser('dw'))->parse("====== Heading ======\n")));
        $this->assertFalse($this->hasHeader((new InstructionParser('md'))->parse("====== Heading ======\n")));
        $this->assertTrue($this->hasHeader((new InstructionParser('md'))->parse("# Heading\n")));
    }

    public function testHandlersChangeTheText(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook(
            'PARSER_WIKITEXT_PREPROCESS',
            'BEFORE',
            null,
            static function (Event $event): void {
                $event->data = "====== Heading ======\n";
            }
        );

        $this->assertTrue($this->hasHeader((new InstructionParser('dw'))->parse('text')));
    }
}
