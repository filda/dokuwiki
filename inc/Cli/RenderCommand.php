<?php

namespace dokuwiki\Cli;

use splitbrain\phpcli\CLI;
use splitbrain\phpcli\Exception;
use splitbrain\phpcli\Options;

/**
 * A simple commandline tool to render some DokuWiki syntax with a given
 * renderer.
 *
 * This may not work for plugins that expect a certain environment to be
 * set up before rendering, but should work for most or even all standard
 * DokuWiki markup
 *
 * @license GPL2
 * @author  Andreas Gohr <andi@splitbrain.org>
 */
class RenderCommand extends CLI
{
    /**
     * @param resource $input stream with the DokuWiki syntax
     * @param bool $autocatch
     */
    public function __construct(protected $input, bool $autocatch = true)
    {
        parent::__construct($autocatch);
    }

    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        $options->setHelp(
            'A simple commandline tool to render some DokuWiki syntax with a given renderer.' .
            "\n\n" .
            'This may not work for plugins that expect a certain environment to be ' .
            'set up before rendering, but should work for most or even all standard ' .
            'DokuWiki markup'
        );
        $options->registerOption('renderer', 'The renderer mode to use. Defaults to xhtml', 'r', 'mode');
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        $renderer = $options->getOpt('renderer');
        if (!is_string($renderer)) {
            $renderer = 'xhtml';
        }

        $source = (string)stream_get_contents($this->input);
        $info = [];
        $result = p_render($renderer, p_get_instructions($source), $info);
        if ($result === null) {
            throw new Exception("No such renderer $renderer");
        }
        echo $result;
    }
}
