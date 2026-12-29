<?php

namespace dokuwiki\Io;

/**
 * Creates and deletes directories
 */
class Directories
{
    /**
     * @param int $mode permissions of created directories, 0 for the default of the system
     */
    public function __construct(protected readonly int $mode = 0)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;
        return new self((int)($conf['dperm'] ?? 0));
    }

    /**
     * Create the directory needed for the given file
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public function createFor(string $file): void
    {
        $directory = dirname($file);
        if (!$this->create($directory)) {
            msg("Creating directory $directory failed", -1);
        }
    }

    /**
     * Creates a directory hierachy.
     *
     * @link    http://php.net/manual/en/function.mkdir.php
     * @author  <saint@corenova.com>
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public function create(string $path): bool
    {
        if (empty($path) || @is_dir($path)) {
            return true;
        }
        if (file_exists($path) || !$this->create(substr($path, 0, (int)strrpos($path, '/')))) {
            return false;
        }
        if (!@mkdir($path)) {
            return false;
        }
        if ($this->mode) {
            chmod($path, $this->mode);
        }
        return true;
    }

    /**
     * Recursively delete a directory
     *
     * @param bool $removeFiles false deletes empty directories only
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function delete(string $path, bool $removeFiles = false): bool
    {
        if ($path === '') {
            return false;
        }
        if (!file_exists($path)) {
            return true; // it's already gone or was never there, count as success
        }
        if (!is_dir($path) || is_link($path)) {
            return $removeFiles && @unlink($path);
        }

        $names = @scandir($path);
        if ($names === false) {
            return false;
        }
        $directories = [];
        $files = [];
        foreach (array_diff($names, ['.', '..']) as $name) {
            $entry = "$path/$name";
            if (is_dir($entry) && !is_link($entry)) {
                $directories[] = $entry;
            } elseif ($removeFiles) {
                $files[] = $entry;
            } else {
                return false; // abort when non empty
            }
        }
        foreach ($directories as $directory) {
            if (!$this->delete($directory, $removeFiles)) {
                return false;
            }
        }
        foreach ($files as $file) {
            if (!@unlink($file)) {
                return false;
            }
        }
        return @rmdir($path);
    }

    /**
     * Creates a unique temporary directory
     *
     * @param string $base where to create it
     * @return string|false path to new directory or false
     *
     * @author Michael Klier <chi@chimeric.de>
     */
    public function createTemporary(string $base): string|false
    {
        $directory = $base . '/' . bin2hex(random_bytes(16));
        return $this->create($directory) ? $directory : false;
    }
}
