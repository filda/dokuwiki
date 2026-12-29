<?php

namespace dokuwiki\test\mock;

use dokuwiki\Extension\CLIPlugin;
use splitbrain\phpcli\Options;

/**
 * Command line tool of a plugin that prints what it was given
 */
class EchoCliPlugin extends CLIPlugin
{
    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        $options->registerOption('loud', 'Print in upper case');
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        $text = implode(' ', $options->getArgs());
        echo $options->getOpt('loud') ? strtoupper($text) : $text;
    }
}
