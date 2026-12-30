<?php

namespace dokuwiki\Rendering;

use Closure;
use Doku_Renderer;

/**
 * Creates the renderer of an output format
 *
 * @author Christopher Smith <chris@jalakai.co.uk>
 */
class RendererFactory
{
    /**
     * @param Closure(string): ?object $loadPlugin Returns the renderer plugin with the given name
     */
    public function __construct(private readonly Closure $loadPlugin)
    {
    }

    public static function fromPlugins(): self
    {
        global $plugin_controller;
        $controller = $plugin_controller;

        return new self(static fn(string $name): ?object => $controller->load('renderer', $name));
    }

    /**
     * @param string $mode Output format
     * @param string $name Configured renderer, a plugin or a bundled one
     */
    public function create(string $mode, string $name): ?Doku_Renderer
    {
        return $this->createBundled($name)
            ?? $this->createPlugin($mode, $name)
            ?? $this->createFallback($mode, $name);
    }

    private function createBundled(string $name): ?Doku_Renderer
    {
        $class = 'Doku_Renderer_' . $name;
        $renderer = class_exists($class) ? new $class() : null;
        return $renderer instanceof Doku_Renderer ? $renderer : null;
    }

    private function createPlugin(string $mode, string $name): ?Doku_Renderer
    {
        $renderer = ($this->loadPlugin)($name);
        if (!$renderer instanceof Doku_Renderer) {
            return null;
        }
        return $mode !== 'xhtml' || $renderer->getFormat() === 'xhtml' ? $renderer : null;
    }

    /**
     * The configuration is wrong, use the bundled renderer of the format
     */
    private function createFallback(string $mode, string $name): ?Doku_Renderer
    {
        $renderer = $this->createBundled($mode);
        if ($renderer === null) {
            msg("No renderer '$name' found for mode '$mode'", -1);
            return null;
        }

        // viewers should see renderered output, so restrict the warning to admins only
        $hint = $mode === 'xhtml' ? " and the 'renderer_xhtml' config setting" : '';
        msg(
            "No renderer '$name' found for mode '$mode', check your plugins$hint."
            . '<br/>Attempting to fallback to the bundled renderer.',
            -1,
            '',
            '',
            MSG_ADMINS_ONLY
        );

        $renderer->nocache(); // the output may include admin alerts
        return $renderer;
    }
}
