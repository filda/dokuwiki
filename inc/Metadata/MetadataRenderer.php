<?php

namespace dokuwiki\Metadata;

use Doku_Renderer_metadata;
use dokuwiki\Extension\Event;

/**
 * Renders the metadata of a page
 *
 * @author Esther Brunner <esther@kaffeehaus.ch>
 */
class MetadataRenderer
{
    /**
     * @param string               $id   Page ID
     * @param array<mixed> $orig The original metadata
     * @return array<mixed>|null The new metadata, null when it could not be rendered
     */
    public function render(string $id, array $orig): ?array
    {
        global $ID, $METADATA_RENDERERS;

        // avoid recursive rendering processes for the same id
        if (isset($METADATA_RENDERERS[$id])) {
            return $orig;
        }

        // p_set_metadata() changes the metadata here while the page is rendered
        $METADATA_RENDERERS[$id] =& $orig;
        $keep = $ID;
        $ID = $id;

        try {
            return $this->renderWithEvent($id, $orig);
        } finally {
            $ID = $keep;
            unset($METADATA_RENDERERS[$id]);
        }
    }

    /**
     * @param array<mixed> $orig
     * @return array<mixed>|null
     */
    private function renderWithEvent(string $id, array &$orig): ?array
    {
        // tells event handlers the page whose metadata this is
        $orig['page'] = $id;
        $event = new Event('PARSER_METADATA_RENDER', $orig);
        if ($event->advise_before()) {
            $instructions = p_cached_instructions(wikiFN($id), false, $id);
            if ($instructions === null) {
                return null;
            }
            $event->result = $this->renderInstructions($instructions, $orig);
        }
        $event->advise_after();

        return is_array($event->result) ? $event->result : null;
    }

    /**
     * @param array<array{string, mixed}> $instructions
     * @param array<mixed> $orig The renderer changes it in place
     * @return array<mixed>
     */
    private function renderInstructions(array $instructions, array &$orig): array
    {
        $renderer = new Doku_Renderer_metadata();
        $renderer->meta =& $orig['current'];
        $renderer->persistent =& $orig['persistent'];

        foreach ($instructions as [$method, $arguments]) {
            $renderer->$method(...array_values((array)$arguments));
        }

        return ['current' => &$renderer->meta, 'persistent' => &$renderer->persistent];
    }
}
