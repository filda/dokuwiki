<?php

namespace dokuwiki\Io;

/**
 * Locks for files
 */
class Lock
{
    /**
     * Tries to lock a file
     *
     * Locking is only done for io_savefile and uses directories
     * inside $conf['lockdir']
     *
     * It waits maximal 3 seconds for the lock, after this time
     * the lock is assumed to be stale and the function goes on
     *
     * @param string $file filename
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function acquire($file)
    {
        global $conf;

        $lockDir = $conf['lockdir'] . '/' . md5($file);
        @ignore_user_abort(1);

        $timeStart = time();
        do {
            //waited longer than 3 seconds? -> stale lock
            if ((time() - $timeStart) > 3) break;
            $locked = @mkdir($lockDir);
            if ($locked) {
                if ($conf['dperm']) {
                    chmod($lockDir, $conf['dperm']);
                }
                break;
            }
            usleep(50);
        } while ($locked === false);
    }

    /**
     * Unlocks a file
     *
     * @param string $file filename
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function release($file)
    {
        global $conf;

        $lockDir = $conf['lockdir'] . '/' . md5($file);
        @rmdir($lockDir);
        @ignore_user_abort(0);
    }
}
