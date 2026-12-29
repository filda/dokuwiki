<?php

namespace dokuwiki\Cli;

use splitbrain\phpcli\CLI;
use splitbrain\phpcli\Options;

/**
 * Remove unwanted languages from a DokuWiki install
 */
class StripLangsCommand extends CLI
{
    /**
     * @param string $rootDir directory of the DokuWiki install
     * @param bool $autocatch
     */
    public function __construct(protected readonly string $rootDir, bool $autocatch = true)
    {
        parent::__construct($autocatch);
    }

    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        $options->setHelp(
            'Remove all languages from the installation, besides the ones specified. English language ' .
            'is never removed!'
        );

        $options->registerOption(
            'keep',
            'Comma separated list of languages to keep in addition to English.',
            'k',
            'langcodes'
        );
        $options->registerOption(
            'english-only',
            'Remove all languages except English',
            'e'
        );
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        $keep = $options->getOpt('keep');
        if (is_string($keep) && $keep) {
            $keep = [...explode(',', $keep), 'en'];
        } elseif ($options->getOpt('english-only')) {
            $keep = ['en'];
        } else {
            echo $options->help();
            return;
        }

        $this->stripDirLangs($this->rootDir . '/inc/lang', $keep);
        $this->processExtensions($this->rootDir . '/lib/plugins', $keep);
        $this->processExtensions($this->rootDir . '/lib/tpl', $keep);
    }

    /**
     * Strip languages from extensions
     *
     * @param string $path path to plugin or template dir
     * @param string[] $keep languages to keep
     */
    protected function processExtensions(string $path, array $keep): void
    {
        foreach ($this->subDirectories($path) as $extension) {
            $this->stripDirLangs("$path/$extension/lang", $keep);
        }
    }

    /**
     * Strip languages from path
     *
     * @param string $path path to lang dir
     * @param string[] $keep languages to keep
     */
    protected function stripDirLangs(string $path, array $keep): void
    {
        foreach (array_diff($this->subDirectories($path), $keep) as $lang) {
            io_rmdir("$path/$lang", true);
        }
    }

    /**
     * @return string[] names of the directories in the given path, none if it does not exist
     */
    protected function subDirectories(string $path): array
    {
        if (!is_dir($path)) {
            return [];
        }
        return array_filter(
            array_diff(scandir($path) ?: [], ['.', '..']),
            static fn(string $entry): bool => is_dir("$path/$entry")
        );
    }
}
