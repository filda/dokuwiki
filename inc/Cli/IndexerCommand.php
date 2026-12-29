<?php

namespace dokuwiki\Cli;

use dokuwiki\Logger;
use dokuwiki\Search\Indexer;
use splitbrain\phpcli\CLI;
use splitbrain\phpcli\Options;

/**
 * Update the Search Index from command line
 */
class IndexerCommand extends CLI
{
    public function __construct(
        protected readonly Indexer $indexer,
        protected readonly string $pageDir,
        bool $autocatch = true
    ) {
        parent::__construct($autocatch);
    }

    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        $options->setHelp(
            'Updates the searchindex by indexing all new or changed pages. When the -c option is ' .
            'given the index is cleared first.'
        );

        $options->registerOption(
            'clear',
            'clear the index before updating',
            'c'
        );
        $options->registerOption(
            'quiet',
            'DEPRECATED',
            'q'
        );
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        if ($options->getOpt('quiet')) {
            Logger::deprecated('Calling bin/indexer.php with -q/--quiet is deprecated. Use --loglevel instead.');
            $this->setLogLevel('emergency');
        }

        $clear = (bool)$options->getOpt('clear');
        if ($clear) {
            $this->clearIndex();
        }
        $this->update($clear);
    }

    /**
     * Update the index
     *
     * @param bool $force index pages that are up to date, too
     */
    protected function update(bool $force): void
    {
        $data = [];
        $this->notice('Searching pages...');
        search($data, $this->pageDir, 'search_allpages', ['skipacl' => true]);
        $this->info(count($data) . ' pages found.');

        foreach (array_column($data, 'id') as $id) {
            $this->index($id, $force);
        }
    }

    /**
     * Index the given page
     */
    protected function index(string $id, bool $force): void
    {
        $this->notice("$id indexing...");
        try {
            $this->indexer->addPage($id, $force);
            $this->success("$id indexed.");
        } catch (\Throwable $e) {
            $this->error("$id indexing error: " . $e->getMessage());
            $this->debug($e->getTraceAsString());
        }
    }

    /**
     * Clear all index files
     */
    protected function clearIndex(): void
    {
        $this->notice('Clearing index...');
        $this->indexer->clear();
        $this->success('Index cleared.');
    }
}
