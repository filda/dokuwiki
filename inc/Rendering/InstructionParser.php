<?php

namespace dokuwiki\Rendering;

use dokuwiki\Extension\Event;
use dokuwiki\Parsing\Handler;
use dokuwiki\Parsing\ModeRegistry;
use dokuwiki\Parsing\Parser;

/**
 * Turns wiki syntax into render instructions
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 * @author Andreas Gohr <andi@splitbrain.org>
 */
class InstructionParser
{
    /**
     * @param string $syntax Syntax flavour to parse under: 'dw', 'md', 'dw+md' or 'md+dw'
     */
    public function __construct(private readonly string $syntax)
    {
    }

    /**
     * @param string $text Raw wiki syntax text
     * @return array<mixed> A list of instruction arrays
     */
    public function parse(string $text): array
    {
        $registry = new ModeRegistry($this->syntax);
        $parser = new Parser(new Handler($registry), $registry);
        foreach ($registry->getModes() as $mode) {
            $parser->addMode($mode['mode'], $mode['obj']);
        }

        /** @var string $text changed by the event handlers */
        Event::createAndTrigger('PARSER_WIKITEXT_PREPROCESS', $text);
        return $parser->parse($text);
    }
}
