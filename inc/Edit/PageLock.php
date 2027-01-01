<?php

namespace dokuwiki\Edit;

use dokuwiki\Input\Input;
use dokuwiki\Session;

/**
 * Locks of pages that somebody edits
 */
class PageLock
{
    public function __construct(private readonly string $user, private readonly int $lockTime)
    {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $conf, $INPUT;

        return new self($INPUT->server->str('REMOTE_USER'), (int)$conf['locktime']);
    }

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
    public function getOwner($id)
    {
        $lock = wikiLockFN($id);

        //no lockfile
        if (!file_exists($lock)) return false;

        //lockfile expired
        if ((time() - filemtime($lock)) > $this->lockTime) {
            @unlink($lock);
            return false;
        }

        //my own lock
        [$ip, $session] = sexplode("\n", io_readFile($lock), 2);
        $sessionId = Session::getInstance()->id();
        if ($ip == $this->user || ($sessionId && $session === $sessionId)) {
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
    public function lock($id)
    {
        if ($this->lockTime == 0) {
            return;
        }

        $lock = wikiLockFN($id);
        if ($this->user) {
            io_saveFile($lock, $this->user);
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
    public function unlock($id)
    {
        $lock = wikiLockFN($id);
        if (file_exists($lock)) {
            @[$ip, $session] = explode("\n", io_readFile($lock));
            if ($ip == $this->user || $session == Session::getInstance()->id()) {
                @unlink($lock);
                return true;
            }
        }
        return false;
    }
}
