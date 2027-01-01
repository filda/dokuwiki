<?php

namespace dokuwiki\Info;

use dokuwiki\ChangeLog\PageChangeLog;
use dokuwiki\Draft;
use dokuwiki\Edit\PageLock;
use dokuwiki\Subscriptions\SubscriberManager;

/**
 * State of the current page for the global $INFO
 */
class PageInfo
{
    public function __construct(private readonly UserInfo $user, private readonly string $page)
    {
    }

    public static function fromRequest(): self
    {
        global $ID;

        return new self(UserInfo::fromRequest(), (string)$ID);
    }

    /**
     * Return info about the current document as associative
     * array.
     *
     * @return array with info about current document
     * @throws Exception
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function get()
    {
        global $REV;
        global $RANGE;
        global $lang;

        $info = $this->user->get($this->page);

        // include ID & REV not redundant, as some parts of DokuWiki may temporarily change $ID, e.g. p_wiki_xhtml
        // FIXME ... perhaps it would be better to ensure the temporary changes weren't necessary
        $info['id'] = $this->page;
        $info['rev'] = $REV;

        $subManager = new SubscriberManager();
        $info['subscribed'] = $subManager->userSubscription();

        $info['locked'] = PageLock::fromRequest()->getOwner($this->page);
        $info['filepath'] = wikiFN($this->page);
        $info['exists'] = file_exists($info['filepath']);
        $info['currentrev'] = @filemtime($info['filepath']);

        if ($REV) {
            //check if current revision was meant
            if ($info['exists'] && ($info['currentrev'] == $REV)) {
                $REV = '';
            } elseif ($RANGE) {
                //section editing does not work with old revisions!
                $REV = '';
                $RANGE = '';
                msg($lang['nosecedit'], 0);
            } else {
                //really use old revision
                $info['filepath'] = wikiFN($this->page, $REV);
                $info['exists'] = file_exists($info['filepath']);
            }
        }
        $info['rev'] = $REV;
        if ($info['exists']) {
            $info['writable'] = (is_writable($info['filepath']) && $info['perm'] >= AUTH_EDIT);
        } else {
            $info['writable'] = ($info['perm'] >= AUTH_CREATE);
        }
        $info['editable'] = ($info['writable'] && empty($info['locked']));
        $info['lastmod'] = @filemtime($info['filepath']);

        //load page meta data
        $info['meta'] = p_get_metadata($this->page);

        //who's the editor
        $pagelog = new PageChangeLog($this->page, 1024);
        if ($REV) {
            $revinfo = $pagelog->getRevisionInfo($REV);
        } elseif (!empty($info['meta']['last_change']) && is_array($info['meta']['last_change'])) {
            $revinfo = $info['meta']['last_change'];
        } else {
            $revinfo = $pagelog->getRevisionInfo($info['lastmod']);
            // cache most recent changelog line in metadata if missing and still valid
            if ($revinfo !== false) {
                $info['meta']['last_change'] = $revinfo;
                p_set_metadata($this->page, ['last_change' => $revinfo]);
            }
        }
        //and check for an external edit
        if ($revinfo !== false && $revinfo['date'] != $info['lastmod']) {
            // cached changelog line no longer valid
            $revinfo = false;
            $info['meta']['last_change'] = $revinfo;
            p_set_metadata($this->page, ['last_change' => $revinfo]);
        }

        if ($revinfo !== false) {
            $info['ip'] = $revinfo['ip'];
            $info['user'] = $revinfo['user'];
            $info['sum'] = $revinfo['sum'];
            // See also $INFO['meta']['last_change'] which is the most recent log line for page $ID.
            // Use $INFO['meta']['last_change']['type']===DOKU_CHANGE_TYPE_MINOR_EDIT in place of $info['minor'].

            $info['editor'] = $revinfo['user'] ?: $revinfo['ip'];
        } else {
            $info['ip'] = null;
            $info['user'] = null;
            $info['sum'] = null;
            $info['editor'] = null;
        }

        // draft
        $draft = new Draft($this->page, $info['client']);
        if ($draft->isDraftAvailable()) {
            $info['draft'] = $draft->getDraftFilename();
        }

        return $info;
    }
}
