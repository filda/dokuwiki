<?php

namespace dokuwiki\Edit;

use dokuwiki\Input\Input;
use dokuwiki\Session;

/**
 * Locks of pages that somebody edits
 */
class PageLock
{
    /**
     * Checks if a given page is currently locked.
     *
     * removes stale lockfiles
     *
     * @param string $id page id
     * @return bool page is locked?
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function getOwner($id)
    {
        global $conf;
        /* @var Input $INPUT */
        global $INPUT;

        $lock = wikiLockFN($id);

        //no lockfile
        if (!file_exists($lock)) return false;

        //lockfile expired
        if ((time() - filemtime($lock)) > $conf['locktime']) {
            @unlink($lock);
            return false;
        }

        //my own lock
        [$ip, $session] = sexplode("\n", io_readFile($lock), 2);
        $sessionId = Session::getInstance()->id();
        if ($ip == $INPUT->server->str('REMOTE_USER') || ($sessionId && $session === $sessionId)) {
            return false;
        }

        return $ip;
    }

    /**
     * Lock a page for editing
     *
     * @param string $id page id to lock
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function lock($id)
    {
        global $conf;
        /* @var Input $INPUT */
        global $INPUT;

        if ($conf['locktime'] == 0) {
            return;
        }

        $lock = wikiLockFN($id);
        if ($INPUT->server->str('REMOTE_USER')) {
            io_saveFile($lock, $INPUT->server->str('REMOTE_USER'));
        } else {
            // the lock stores the session ID, the stored value makes sure that the anonymous editor has a session
            $session = Session::getInstance();
            if (!$session->has('editor')) $session->set('editor', true);
            io_saveFile($lock, clientIP() . "\n" . $session->id());
        }
    }

    /**
     * Unlock a page if it was locked by the user
     *
     * @param string $id page id to unlock
     * @return bool true if a lock was removed
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function unlock($id)
    {
        /* @var Input $INPUT */
        global $INPUT;

        $lock = wikiLockFN($id);
        if (file_exists($lock)) {
            @[$ip, $session] = explode("\n", io_readFile($lock));
            if ($ip == $INPUT->server->str('REMOTE_USER') || $session == Session::getInstance()->id()) {
                @unlink($lock);
                return true;
            }
        }
        return false;
    }
}
