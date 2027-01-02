<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;

/**
 * Content of the media manager in the popup window
 */
class MediaPopup
{
    /**
     * @param array<mixed>|null $inUse pages that use the image
     */
    public function __construct(
        private readonly string $namespace,
        private readonly ?int $permission,
        private readonly string $jumpTo,
        private readonly string $image,
        private readonly ?array $inUse,
        private readonly Input $input
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $NS, $AUTH, $JUMPTO, $IMG, $INUSE, $INPUT;

        return new self(
            (string)$NS,
            $AUTH,
            (string)$JUMPTO,
            (string)$IMG,
            is_array($INUSE) ? $INUSE : null,
            $INPUT
        );
    }

    /**
     * prints the "main content" in the mediamanager popup
     *
     * Depending on the user's actions this may be a list of
     * files in a namespace, the meta editing dialog or
     * a message of referencing pages
     *
     * Only allowed in mediamanager.php
     *
     * @triggers MEDIAMANAGER_CONTENT_OUTPUT
     * @param bool $fromajax - set true when calling this function via ajax
     * @param string $sort
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function showContent($fromajax = false, $sort = 'natural')
    {
        $do = $this->input->extract('do')->str('do');
        if (in_array($do, ['save', 'cancel'])) $do = '';

        if (!$do) {
            if ($this->input->bool('edit')) {
                $do = 'metaform';
            } elseif (is_array($this->inUse)) {
                $do = 'filesinuse';
            } else {
                $do = 'filelist';
            }
        }

        // output the content pane, wrapped in an event.
        if (!$fromajax) echo '<div id="media__content">';
        $data = ['do' => $do];
        $evt = new Event('MEDIAMANAGER_CONTENT_OUTPUT', $data);
        if ($evt->advise_before()) {
            $do = $data['do'];
            if ($do == 'filesinuse') {
                media_filesinuse($this->inUse, $this->image);
            } elseif ($do == 'filelist') {
                media_filelist($this->namespace, $this->permission, $this->jumpTo, false, $sort);
            } elseif ($do == 'searchlist') {
                media_searchlist($this->input->str('q'), $this->namespace, $this->permission);
            } else {
                msg('Unknown action ' . hsc($do), -1);
            }
        }
        $evt->advise_after();
        unset($evt);
        if (!$fromajax) echo '</div>';
    }

    /**
     * prints the namespace tree in the mediamanager popup
     *
     * Only allowed in mediamanager.php
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function showTree()
    {
        echo '<div id="media__tree">';
        media_nstree($this->namespace);
        echo '</div>';
    }
}
