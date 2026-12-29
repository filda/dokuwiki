<?php

namespace dokuwiki\Io;

/**
 * Locks for files
 *
 * A lock is a directory named after the file.
 */
class Lock
{
    /**
     * @param string $directory where to keep the locks
     * @param int $mode permissions of the created directories, 0 for the default of the system
     * @param int $timeout in seconds, how long to wait for a lock
     */
    public function __construct(
        protected readonly string $directory,
        protected readonly int $mode = 0,
        protected readonly int $timeout = 3
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;
        return new self($conf['lockdir'], (int)$conf['dperm']);
    }

    /**
     * Tries to lock a file
     *
     * It waits until the timeout, after this time the lock is assumed to be stale
     * and the function goes on
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function acquire(string $file): void
    {
        $lock = $this->path($file);
        ignore_user_abort(true);

        $start = time();
        while (!@mkdir($lock)) {
            usleep(50);
            if (time() - $start > $this->timeout) {
                return;
            }
        }
        if ($this->mode) {
            chmod($lock, $this->mode);
        }
    }

    /**
     * Unlocks a file
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function release(string $file): void
    {
        @rmdir($this->path($file));
        ignore_user_abort(false);
    }

    protected function path(string $file): string
    {
        return $this->directory . '/' . hash('sha256', $file);
    }
}
