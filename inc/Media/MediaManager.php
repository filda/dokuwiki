<?php

namespace dokuwiki\Media;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\Session;

/**
 * Handles the actions of the media manager, see lib/exe/mediamanager.php
 *
 * The functions for the output read the selected namespace and file from globals.
 */
class MediaManager
{
    /**
     * @param Input $input
     * @param bool $fullscreen false for the popup
     */
    public function __construct(protected readonly Input $input, protected readonly bool $fullscreen = false)
    {
    }

    /**
     * Do what the request asks for and set the globals for the output
     *
     * @return int|null permission for the namespace, null when the popup must not be shown
     */
    public function handle(): ?int
    {
        global $INFO, $JSINFO, $lang;

        // handle passed message
        if ($this->input->str('msg1')) {
            msg(hsc($this->input->str('msg1')), 1);
        }
        if ($this->input->str('err')) {
            msg(hsc($this->input->str('err')), -1);
        }

        $this->select();

        $INFO = array_merge($INFO ?: [], mediainfo());
        $JSINFO['id'] = '';
        $JSINFO['namespace'] = '';
        $permission = $INFO['perm'];

        $tmp = [];
        Event::createAndTrigger('MEDIAMANAGER_STARTED', $tmp);
        Session::getInstance()->close();

        // do not display the manager if user does not have read access
        if ($permission < AUTH_READ && !$this->fullscreen) {
            http_status(403);
            echo $lang['accessdenied'];
            return null;
        }

        $this->upload();
        $this->saveMeta();
        $this->restore();
        $this->delete();

        return $permission;
    }

    /**
     * Get the namespace to display, either direct or from the file
     */
    protected function select(): void
    {
        global $NS, $IMG, $DEL;

        if ($this->input->str('delete')) {
            $DEL = cleanID($this->input->str('delete'));
        }
        $IMG = null;
        foreach (['delete', 'edit', 'img'] as $parameter) {
            if ($this->input->str($parameter)) {
                $IMG = cleanID($this->input->str($parameter));
                break;
            }
        }
        $NS = $IMG === null ? cleanID($this->input->str('ns')) : getNS($IMG);
    }

    protected function upload(): void
    {
        global $NS, $JUMPTO, $lang;

        // give info on PHP caught upload errors
        $error = $_FILES['upload']['error'] ?? UPLOAD_ERR_OK;
        if ($error) {
            msg(match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => sprintf(
                    $lang['uploadsize'],
                    filesize_h(php_to_byte((string)ini_get('upload_max_filesize')))
                ),
                default => $lang['uploadfail'] . ' (' . $error . ')',
            }, -1);
            unset($_FILES['upload']);
        }

        if (!empty($_FILES['upload']['tmp_name'])) {
            $JUMPTO = media_upload((string)$NS);
            if ($JUMPTO) {
                $NS = getNS($JUMPTO);
            }
        }
    }

    protected function saveMeta(): void
    {
        global $IMG, $JUMPTO;

        $save = array_key_exists('save', $this->input->arr('do')) ||
            array_key_exists('save', $this->input->arr('mediado')) ||
            $this->input->str('mediado') === 'save';
        if ($IMG && $save) {
            $JUMPTO = media_metasave($IMG, $this->input->arr('meta'));
        }
    }

    protected function restore(): void
    {
        global $REV, $JUMPTO, $conf;

        if (!$conf['mediarevisions']) {
            return;
        }
        if ($this->input->int('rev')) {
            $REV = $this->input->int('rev');
        }
        if ($this->input->str('mediado') === 'restore' && checkSecurityToken()) {
            $JUMPTO = media_restore($this->input->str('image'), $REV);
        }
    }

    protected function delete(): void
    {
        global $DEL, $lang;

        if (!$DEL) {
            return;
        }

        $res = checkSecurityToken() ? media_delete($DEL) : 0;
        if ($res & DOKU_MEDIA_DELETED) {
            $msg = sprintf($lang['deletesucc'], noNS($DEL));
            if ($res & DOKU_MEDIA_EMPTY_NS && !$this->fullscreen) {
                // current namespace was removed. redirecting to root ns passing msg along
                send_redirect(DOKU_URL . 'lib/exe/mediamanager.php?msg1=' .
                    rawurlencode($msg) . '&edid=' . $this->input->str('edid'));
            }
            msg($msg, 1);
        } elseif ($res & DOKU_MEDIA_INUSE) {
            msg(sprintf($lang['mediainuse'], noNS($DEL)), 0);
        } else {
            msg(sprintf($lang['deletefail'], noNS($DEL)), -1);
        }
    }
}
