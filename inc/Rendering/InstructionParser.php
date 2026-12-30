<?php

namespace dokuwiki\Rendering;

use dokuwiki\Extension\Event;
use dokuwiki\Parsing\Handler;
use dokuwiki\Parsing\ModeRegistry;
use dokuwiki\Parsing\Parser;

/**
 * Turns wiki syntax into render instructions
 */
class InstructionParser
{
    /**
     * turns a page into a list of instructions
     *
     * This is the one place in the parser pipeline where the configured wiki
     * syntax preference ($conf['syntax']) is read. From here on the syntax is
     * a parameter carried by the ModeRegistry, never a global lookup.
     *
     * @param string $text raw wiki syntax text
     * @param string|null $syntax syntax flavour to parse under: 'dw', 'md',
     *     'dw+md' or 'md+dw'. null (the default) means "use the configured
     *     $conf['syntax']" — appropriate for user content. Locale/bundled
     *     callers pass 'dw' explicitly.
     * @return array a list of instruction arrays
     * @author Harry Fuecks <hfuecks@gmail.com>
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function parse($text, $syntax = null)
    {
        global $conf;

        $registry = new ModeRegistry($syntax ?? $conf['syntax']);

        // Create the parser and handler
        $Handler = new Handler($registry);
        $Parser = new Parser($Handler, $registry);

        //add modes to parser
        foreach ($registry->getModes() as $mode) {
            $Parser->addMode($mode['mode'], $mode['obj']);
        }

        // Do the parsing
        Event::createAndTrigger('PARSER_WIKITEXT_PREPROCESS', $text);
        return $Parser->parse($text);
    }
}
