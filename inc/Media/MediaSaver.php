<?php

namespace dokuwiki\Media;

use dokuwiki\ChangeLog\MediaChangeLog;
use dokuwiki\Extension\Event;
use dokuwiki\Subscriptions\MediaSubscriptionSender;

/**
 * Saves new media files and keeps the old ones
 */
class MediaSaver
{
    /**
     * @param ContentCheck $contentCheck
     * @param bool $keepRevisions false to replace the old versions
     * @param int $permissions of the files
     * @param string $notify mail addresses that are told about new files
     * @param int $restoredRevision the revision that is saved again, 0 for a new file
     */
    public function __construct(
        private readonly ContentCheck $contentCheck,
        private readonly bool $keepRevisions,
        private readonly int $permissions,
        private readonly string $notify,
        private readonly int $restoredRevision
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf, $REV;

        return new self(
            ContentCheck::fromConfig(),
            (bool)$conf['mediarevisions'],
            (int)$conf['fmode'],
            (string)$conf['notify'],
            (int)$REV
        );
    }

    /**
     * This generates an action event and delegates to _media_upload_action().
     * Action plugins are allowed to pre/postprocess the uploaded file.
     * (The triggered event is preventable.)
     *
     * Event data:
     * $data[0]     fn_tmp:    the temporary file name (read from $_FILES)
     * $data[1]     fn:        the file name of the uploaded file
     * $data[2]     id:        the future directory id of the uploaded file
     * $data[3]     imime:     the mimetype of the uploaded file
     * $data[4]     overwrite: if an existing file is going to be overwritten
     * $data[5]     move:      name of function that performs move/copy/..
     *
     * @triggers MEDIA_UPLOAD_FINISH
     *
     * @param array  $file
     * @param string $id   media id
     * @param bool   $ow   overwrite?
     * @param int    $auth permission level
     * @param string $move name of functions that performs move/copy/..
     * @return false|array|string
     */
    public function save($file, $id, $ow, $auth, $move)
    {
        if ($auth < AUTH_UPLOAD) {
            return ["You don't have permissions to upload files.", -1];
        }

        if (!isset($file['mime']) || !isset($file['ext'])) {
            [$ext, $mime] = mimetype($id);
            if (!isset($file['mime'])) {
                $file['mime'] = $mime;
            }
            if (!isset($file['ext'])) {
                $file['ext'] = $ext;
            }
        }

        global $lang;

        // get filename
        $id   = cleanID($id);
        $fn   = mediaFN($id);

        // get filetype regexp
        $types = array_keys(getMimeTypes());
        $types = array_map(
            static fn($q) => preg_quote($q, "/"),
            $types
        );
        $regex = implode('|', $types);

        // because a temp file was created already
        if (!preg_match('/\.(' . $regex . ')$/i', $fn)) {
            return [$lang['uploadwrong'], -1];
        }

        //check for overwrite
        $overwrite = file_exists($fn);
        $auth_ow = (($this->keepRevisions) ? AUTH_UPLOAD : AUTH_DELETE);
        if ($overwrite && (!$ow || $auth < $auth_ow)) {
            return [$lang['uploadexist'], 0];
        }
        // check for valid content
        $ok = $this->contentCheck->check($file['name'], $file['mime']);
        if ($ok == -1) {
            return [sprintf($lang['uploadbadcontent'], '.' . $file['ext']), -1];
        }
        if ($ok == -2) {
            return [$lang['uploadspam'], -1];
        }
        if ($ok == -3) {
            return [$lang['uploadxss'], -1];
        }

        // prepare event data
        $data = [];
        $data[0] = $file['name'];
        $data[1] = $fn;
        $data[2] = $id;
        $data[3] = $file['mime'];
        $data[4] = $overwrite;
        $data[5] = $move;

        // trigger event
        return Event::createAndTrigger('MEDIA_UPLOAD_FINISH', $data, $this->finishEvent(...), true);
    }

    /**
     * Callback adapter for media_upload_finish() triggered by MEDIA_UPLOAD_FINISH
     *
     * @author Michael Klier <chi@chimeric.de>
     *
     * @param array $data event data
     * @return false|array|string
     */
    public function finishEvent($data)
    {
        // fixme do further sanity tests of given data?
        if (is_array($data) && count($data) === 6) {
            return $this->finish($data[0], $data[1], $data[2], $data[3], $data[4], $data[5]);
        }
        return false; //callback error
    }

    /**
     * Saves an uploaded media file
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Michael Klier <chi@chimeric.de>
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $fn_tmp
     * @param string $fn
     * @param string $id        media id
     * @param string $imime     mime type
     * @param bool   $overwrite overwrite existing?
     * @param string $move      function name
     * @return array|string
     */
    public function finish($fn_tmp, $fn, $id, $imime, $overwrite, $move = 'move_uploaded_file')
    {
        global $lang;

        $old = @filemtime($fn);
        if (!file_exists(mediaFN($id, $old)) && file_exists($fn)) {
            // add old revision to the attic if missing
            $this->saveOldRevision($id);
        }

        // prepare directory
        io_createNamespace($id, 'media');

        $filesize_old = file_exists($fn) ? filesize($fn) : 0;

        if ($move($fn_tmp, $fn)) {
            @clearstatcache(true, $fn);
            $new = @filemtime($fn);
            // Set the correct permission here.
            // Always chmod media because they may be saved with different permissions than expected from the php umask.
            // (Should normally chmod to $conf['fperm'] only if $conf['fperm'] is set.)
            chmod($fn, $this->permissions);
            msg($lang['uploadsucc'], 1);
            $this->notify($id, $fn, $imime, $old, $new);
            // add a log entry to the media changelog
            $filesize_new = filesize($fn);
            $sizechange = $filesize_new - $filesize_old;
            if ($this->restoredRevision) {
                addMediaLogEntry(
                    $new,
                    $id,
                    DOKU_CHANGE_TYPE_REVERT,
                    sprintf($lang['restored'], dformat($this->restoredRevision)),
                    $this->restoredRevision,
                    null,
                    $sizechange
                );
            } elseif ($overwrite) {
                addMediaLogEntry($new, $id, DOKU_CHANGE_TYPE_EDIT, '', '', null, $sizechange);
            } else {
                addMediaLogEntry($new, $id, DOKU_CHANGE_TYPE_CREATE, $lang['created'], '', null, $sizechange);
            }
            return $id;
        }
        return [$lang['uploadfail'], -1];
    }

    /**
     * Moves the current version of media file to the media_attic
     * directory
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $id
     * @return int - revision date
     */
    public function saveOldRevision($id)
    {
        global $lang;

        $oldf = mediaFN($id);
        if (!file_exists($oldf)) return '';
        $date = filemtime($oldf);
        if (!$this->keepRevisions) return $date;

        $medialog = new MediaChangeLog($id);
        if (!$medialog->getRevisionInfo($date)) {
            // there was an external edit,
            // there is no log entry for current version of file
            $sizechange = filesize($oldf);
            if (!file_exists(mediaMetaFN($id, '.changes'))) {
                addMediaLogEntry($date, $id, DOKU_CHANGE_TYPE_CREATE, $lang['created'], '', null, $sizechange);
            } else {
                $oldRev = $medialog->getRevisions(-1, 1); // from changelog
                $oldRev = (int) (empty($oldRev) ? 0 : $oldRev[0]);
                $filesize_old = filesize(mediaFN($id, $oldRev));
                $sizechange -= $filesize_old;

                addMediaLogEntry($date, $id, DOKU_CHANGE_TYPE_EDIT, '', '', null, $sizechange);
            }
        }

        $newf = mediaFN($id, $date);
        io_makeFileDir($newf);
        if (copy($oldf, $newf)) {
            // Set the correct permission here.
            // Always chmod media because they may be saved with different permissions than expected from the php umask.
            // (Should normally chmod to $conf['fperm'] only if $conf['fperm'] is set.)
            chmod($newf, $this->permissions);
        }
        return $date;
    }

    /**
     * Send a notify mail on uploads
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string   $id      media id
     * @param string   $file    path to file
     * @param string   $mime    mime type
     * @param bool|int $old_rev revision timestamp or false
     */
    public function notify($id, $file, $mime, $old_rev = false, $current_rev = false)
    {
        if (empty($this->notify)) return; //notify enabled?

        $subscription = new MediaSubscriptionSender();
        $subscription->sendMediaDiff($this->notify, 'uploadmail', $id, $old_rev, $current_rev);
    }
}
