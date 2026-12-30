<?php

namespace dokuwiki\Rendering;

use Doku_Renderer;
use dokuwiki\Extension\Event;

/**
 * Renders a list of instructions
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 * @author Andreas Gohr <andi@splitbrain.org>
 */
class InstructionRenderer
{
    public function __construct(private readonly Doku_Renderer $renderer)
    {
    }

    /**
     * @param string       $mode         Output format
     * @param array<array{string, mixed}> $instructions
     * @param int|string   $dateAt       Link to the revisions valid at this time
     */
    public function render(string $mode, array $instructions, int|string $dateAt = ''): string
    {
        $this->renderer->reset();
        if ($dateAt) {
            $this->renderer->date_at = $dateAt;
        }
        $this->renderer->smileys = getSmileys();
        $this->renderer->entities = getEntities();
        $this->renderer->acronyms = getAcronyms();
        $this->renderer->interwiki = getInterwiki();

        foreach ($instructions as [$method, $arguments]) {
            if (method_exists($this->renderer, $method)) {
                $this->renderer->$method(...array_values((array)($arguments ?: [])));
            }
        }

        $data = [$mode, &$this->renderer->doc];
        Event::createAndTrigger('RENDERER_CONTENT_POSTPROCESS', $data);
        return $this->renderer->doc;
    }
}
