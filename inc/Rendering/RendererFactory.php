<?php

namespace dokuwiki\Rendering;

use Doku_Renderer;
use dokuwiki\Extension\PluginController;

/**
 * Creates the renderer of an output format
 */
class RendererFactory
{
    /**
     * Figure out the correct renderer class to use for $mode,
     * instantiate and return it
     *
     * @param string $mode Mode of the renderer to get
     * @return null|Doku_Renderer The renderer
     *
     * @author Christopher Smith <chris@jalakai.co.uk>
     */
    public static function create($mode)
    {
        /** @var PluginController $plugin_controller */
        global $conf, $plugin_controller;

        $rname = empty($conf['renderer_' . $mode]) ? $mode : $conf['renderer_' . $mode];
        $rclass = "Doku_Renderer_$rname";

        // if requested earlier or a bundled renderer
        if (class_exists($rclass)) {
            return new $rclass();
        }

        // not bundled, see if its an enabled renderer plugin & when $mode is 'xhtml', the renderer can supply that format.
        /** @var Doku_Renderer $Renderer */
        $Renderer = $plugin_controller->load('renderer', $rname);
        if ($Renderer && is_a($Renderer, 'Doku_Renderer') && ($mode != 'xhtml' || $mode == $Renderer->getFormat())) {
            return $Renderer;
        }

        // there is a configuration error!
        // not bundled, not a valid enabled plugin, use $mode to try to fallback to a bundled renderer
        $rclass = "Doku_Renderer_$mode";
        if (class_exists($rclass)) {
            // viewers should see renderered output, so restrict the warning to admins only
            $msg = "No renderer '$rname' found for mode '$mode', check your plugins";
            if ($mode == 'xhtml') {
                $msg .= " and the 'renderer_xhtml' config setting";
            }
            $msg .= ".<br/>Attempting to fallback to the bundled renderer.";
            msg($msg, -1, '', '', MSG_ADMINS_ONLY);

            $Renderer = new $rclass();
            $Renderer->nocache();     // fallback only (and may include admin alerts), don't cache
            return $Renderer;
        }

        // fallback failed, alert the world
        msg("No renderer '$rname' found for mode '$mode'", -1);
        return null;
    }
}
