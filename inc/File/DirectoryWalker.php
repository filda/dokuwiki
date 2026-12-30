<?php

namespace dokuwiki\File;

use dokuwiki\Utf8\Sort;
use RuntimeException;

/**
 * Walks through the files and directories below a base directory
 */
class DirectoryWalker
{
    /** @var callable */
    protected $callback;

    /**
     * @param string $base where to start the search
     * @param callable $callback called for each file and directory with the results by reference, the base, the path
     *                           below the base, 'd' or 'f', the recursion level and the options. It decides for a
     *                           directory if it is searched, too.
     * @param mixed $options passed to the callback
     * @param mixed $sort 'natural' to use natural order sorting (default); 'date' to sort by filemtime; leave empty
     *                    to skip sorting.
     */
    public function __construct(
        protected readonly string $base,
        callable $callback,
        protected readonly mixed $options = [],
        protected readonly mixed $sort = 'natural'
    ) {
        // safeguard against runaways #1452
        if ($base === '' || $base === '/') {
            throw new RuntimeException('No valid $base passed to search() - possible misconfiguration or bug');
        }
        $this->callback = $callback;
    }

    /**
     * Recurse directory
     *
     * @param mixed[] $data the results of the search are stored here
     * @param string $dir current directory beyond the base
     * @param int $level recursion level
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public function walk(&$data, string $dir = '', int $level = 1): void
    {
        [$dirs, $files] = $this->read($dir);

        //give directories to userfunction then recurse
        foreach ($dirs as $path) {
            if ($this->call($data, $path, 'd', $level)) {
                $this->walk($data, $path, $level + 1);
            }
        }
        //now handle the files
        foreach ($files as $path) {
            $this->call($data, $path, 'f', $level);
        }
    }

    /**
     * @param mixed[] $data
     */
    protected function call(&$data, string $path, string $type, int $level): mixed
    {
        return call_user_func_array($this->callback, [&$data, $this->base, $path, $type, $level, $this->options]);
    }

    /**
     * @return array{string[], string[]} the sorted directories and files with their paths beyond the base
     */
    protected function read(string $dir): array
    {
        $handle = @opendir($this->base . '/' . $dir);
        if (!$handle) {
            return [[], []];
        }

        $dirs = [];
        $files = [];
        while (($name = readdir($handle)) !== false) {
            if ($name[0] === '.' || $name[0] === '_') {
                continue; //skip hidden files and upper dirs
            }
            $path = $dir . '/' . $name;
            if (is_dir($this->base . '/' . $path)) {
                $dirs[] = $path;
            } else {
                $files[] = $path;
            }
        }
        closedir($handle);

        if (!empty($this->sort)) {
            $files = $this->sortFiles($files);
            Sort::asortFN($dirs);
        }
        return [$dirs, $files];
    }

    /**
     * @param string[] $files
     * @return string[]
     */
    protected function sortFiles(array $files): array
    {
        if ($this->sort == 'date') {
            $times = array_map(fn(string $path): int => (int)@filemtime($this->base . '/' . $path), $files);
            array_multisort($times, SORT_NUMERIC, SORT_DESC, $files);
        } else {
            Sort::asortFN($files);
        }
        return $files;
    }
}
