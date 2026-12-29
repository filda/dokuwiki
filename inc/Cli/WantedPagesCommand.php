<?php

namespace dokuwiki\Cli;

use dokuwiki\File\PageResolver;
use dokuwiki\Utf8\Sort;
use splitbrain\phpcli\CLI;
use splitbrain\phpcli\Exception;
use splitbrain\phpcli\Options;

/**
 * Find wanted pages
 */
class WantedPagesCommand extends CLI
{
    /**
     * @param string $pageDir directory with the pages of the wiki
     * @param bool $camelCase are CamelCase words links?
     * @param bool $autocatch
     */
    public function __construct(
        protected readonly string $pageDir,
        protected readonly bool $camelCase,
        bool $autocatch = true
    ) {
        parent::__construct($autocatch);
    }

    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        $options->setHelp(
            'Outputs a list of wanted pages (pages that do not exist yet) and their origin pages ' .
            ' (the pages that are linkin to these missing pages).'
        );
        $options->registerArgument(
            'namespace',
            'The namespace to lookup. Defaults to root namespace',
            false
        );

        $options->registerOption(
            'sort',
            'Sort by wanted or origin page',
            's',
            '(wanted|origin)'
        );

        $options->registerOption(
            'skip',
            'Do not show the second dimension',
            'k'
        );
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        $args = $options->getArgs();
        $startDir = dirname(wikiFN($args ? $args[0] . ':xxx' : 'xxx'));
        $this->info("searching $startDir");

        $byOrigin = $options->getOpt('sort') === 'origin';
        $result = [];
        foreach ($this->getPageFiles($startDir) as $file) {
            $id = pathID(substr($file, strlen($this->pageDir) + 1));
            foreach ($this->getWantedPages($id, $file) as $wanted) {
                if ($byOrigin) {
                    $result[$id][] = $wanted;
                } else {
                    $result[$wanted][] = $id;
                }
            }
        }

        Sort::ksort($result);
        foreach ($result as $main => $subs) {
            if ($options->getOpt('skip')) {
                echo "$main\n";
                continue;
            }
            $subs = array_unique($subs);
            Sort::sort($subs);
            foreach ($subs as $sub) {
                printf("%-40s %s\n", $main, $sub);
            }
        }
    }

    /**
     * Collects recursively the pages in a namespace
     *
     * @return string[] paths of the pages
     * @throws Exception
     */
    protected function getPageFiles(string $dir): array
    {
        if (!is_dir($dir)) {
            throw new Exception("Unable to read directory $dir");
        }

        $files = [];
        foreach (array_diff(scandir($dir) ?: [], ['.', '..']) as $entry) {
            $path = "$dir/$entry";
            if (is_dir($path)) {
                if (!str_starts_with($entry, '_')) {
                    array_push($files, ...$this->getPageFiles($path));
                }
            } elseif (str_ends_with($entry, '.txt')) {
                $files[] = $path;
            }
        }
        return $files;
    }

    /**
     * Get the missing pages the given page links to
     *
     * @param string $id page id
     * @param string $file path of the page
     * @return string[] page ids
     */
    protected function getWantedPages(string $id, string $file): array
    {
        $linkTypes = $this->camelCase ? ['internallink', 'camelcaselink'] : ['internallink'];
        $resolver = new PageResolver($id);
        $wanted = [];
        foreach (p_get_instructions((string)file_get_contents($file)) as $instruction) {
            if (!in_array($instruction[0], $linkTypes, true)) {
                continue;
            }
            $link = $resolver->resolveId($instruction[1][0]);
            if (!page_exists($link)) {
                [$wanted[]] = explode('#', $link); // record pages without hashes
            }
        }
        return $wanted;
    }
}
