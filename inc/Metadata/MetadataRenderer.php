<?php

namespace dokuwiki\Metadata;

use Doku_Renderer_metadata;
use dokuwiki\Extension\Event;
use dokuwiki\Rendering\InstructionCache;

/**
 * Renders the metadata of a page
 */
class MetadataRenderer
{
    /**
     * renders the metadata of a page
     *
     * @param string $id page id
     * @param array $orig the original metadata
     * @return array|null array('current'=> array,'persistent'=> array);
     * @author Esther Brunner <esther@kaffeehaus.ch>
     *
     */
    public static function render($id, $orig)
    {
        // make sure the correct ID is in global ID
        global $ID, $METADATA_RENDERERS;

        // avoid recursive rendering processes for the same id
        if (isset($METADATA_RENDERERS[$id])) {
            return $orig;
        }

        // store the original metadata in the global $METADATA_RENDERERS so p_set_metadata can use it
        $METADATA_RENDERERS[$id] =& $orig;

        $keep = $ID;
        $ID = $id;

        // add an extra key for the event - to tell event handlers the page whose metadata this is
        $orig['page'] = $id;
        $evt = new Event('PARSER_METADATA_RENDER', $orig);
        if ($evt->advise_before()) {
            // get instructions
            $instructions = InstructionCache::get(wikiFN($id), false, $id);
            if (is_null($instructions)) {
                $ID = $keep;
                unset($METADATA_RENDERERS[$id]);
                return null; // something went wrong with the instructions
            }

            // set up the renderer
            $renderer = new Doku_Renderer_metadata();
            $renderer->meta =& $orig['current'];
            $renderer->persistent =& $orig['persistent'];

            // loop through the instructions
            foreach ($instructions as $instruction) {
                // execute the callback against the renderer
                call_user_func_array([&$renderer, $instruction[0]], (array)$instruction[1]);
            }

            $evt->result = ['current' => &$renderer->meta, 'persistent' => &$renderer->persistent];
        }
        $evt->advise_after();

        // clean up
        $ID = $keep;
        unset($METADATA_RENDERERS[$id]);
        return $evt->result;
    }
}
