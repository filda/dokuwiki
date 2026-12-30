<?php

namespace dokuwiki\Rendering;

use dokuwiki\Extension\Event;

/**
 * Renders a list of instructions
 */
class InstructionRenderer
{
    /**
     * Renders a list of instruction to the specified output mode
     *
     * In the $info array is information from the renderer returned
     *
     * @param string $mode
     * @param array|null|false $instructions
     * @param array $info returns render info like enabled toc and cache
     * @param string $date_at
     * @return null|string rendered output
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     */
    public static function render($mode, $instructions, &$info, $date_at = '')
    {
        if (is_null($instructions)) return '';
        if ($instructions === false) return '';

        $Renderer = RendererFactory::create($mode);
        if (is_null($Renderer)) return null;

        $Renderer->reset();

        if ($date_at) {
            $Renderer->date_at = $date_at;
        }

        $Renderer->smileys = getSmileys();
        $Renderer->entities = getEntities();
        $Renderer->acronyms = getAcronyms();
        $Renderer->interwiki = getInterwiki();

        // Loop through the instructions
        foreach ($instructions as $instruction) {
            // Execute the callback against the Renderer
            if (method_exists($Renderer, $instruction[0])) {
                call_user_func_array([&$Renderer, $instruction[0]], $instruction[1] ?: []);
            }
        }

        //set info array
        $info = $Renderer->info;

        // Post process and return the output
        $data = [$mode, & $Renderer->doc];
        Event::createAndTrigger('RENDERER_CONTENT_POSTPROCESS', $data);
        return $Renderer->doc;
    }
}
