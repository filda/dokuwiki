<?php

namespace dokuwiki\Media;

use JpegMeta;
use dokuwiki\Extension\Event;
use dokuwiki\Search\MetadataSearch;
use dokuwiki\Utf8\PhpString;

/**
 * Changes of existing media files
 */
class MediaFiles
{
    /**
     * @param MediaSaver $saver
     * @param bool $checkReferences true to keep the files that are used in a page
     * @param bool $keepRevisions false when old versions are not kept
     * @param int $permissions of the files, 0 to keep the ones of the system
     */
    public function __construct(
        private readonly MediaSaver $saver,
        private readonly bool $checkReferences,
        private readonly bool $keepRevisions,
        private readonly int $permissions
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self(
            MediaSaver::fromConfig(),
            (bool)$conf['refcheck'],
            (bool)$conf['mediarevisions'],
            (int)$conf['fperm']
        );
    }

    /**
     * Handles the saving of image meta data
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $id media id
     * @param array $data
     * @return false|string
     */
    public function saveMeta($id, $data)
    {
        if (auth_quickaclcheck(mediaAclPath($id)) < AUTH_UPLOAD) return false;
        if (!checkSecurityToken()) return false;
        global $lang;
        $src = mediaFN($id);

        $meta = new JpegMeta($src);
        $meta->_parseAll();

        foreach ($data as $key => $val) {
            $val = trim($val);
            if (empty($val)) {
                $meta->deleteField($key);
            } else {
                $meta->setField($key, $val);
            }
        }

        $old = @filemtime($src);
        if (!file_exists(mediaFN($id, $old)) && file_exists($src)) {
            // add old revision to the attic
            $this->saver->saveOldRevision($id);
        }
        $filesize_old = filesize($src);
        if ($meta->save()) {
            if ($this->permissions) chmod($src, $this->permissions);
            @clearstatcache(true, $src);
            $new = @filemtime($src);
            $filesize_new = filesize($src);
            $sizechange = $filesize_new - $filesize_old;

            // add a log entry to the media changelog
            addMediaLogEntry($new, $id, DOKU_CHANGE_TYPE_EDIT, $lang['media_meta_edited'], '', null, $sizechange);

            msg($lang['metasaveok'], 1);
            return $id;
        }
        msg($lang['metasaveerr'], -1);
        return false;
    }

    /**
     * Convenience function to check if a media file is still in use
     *
     * @author Michael Klier <chi@chimeric.de>
     *
     * @param string $id media id
     * @return array|bool
     */
    public function getReferences($id)
    {
        if ($this->checkReferences) {
            $mediareferences = (new MetadataSearch())->mediause($id, true);
            if ($mediareferences === []) {
                return false;
            }
            return $mediareferences;
        }
        return false;
    }

    /**
     * Handles media file deletions
     *
     * If configured, checks for media references before deletion
     *
     * @author             Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $id media id
     * @param null|int $auth no longer used
     * @return int One of: 0,
     *                     DOKU_MEDIA_DELETED,
     *                     DOKU_MEDIA_DELETED | DOKU_MEDIA_EMPTY_NS,
     *                     DOKU_MEDIA_NOT_AUTH,
     *                     DOKU_MEDIA_INUSE
     */
    public function delete($id, $auth = null)
    {
        global $lang;
        $auth = auth_quickaclcheck(mediaAclPath($id));
        if ($auth < AUTH_DELETE) return DOKU_MEDIA_NOT_AUTH;
        if ($this->getReferences($id)) return DOKU_MEDIA_INUSE;

        $file = mediaFN($id);

        // trigger an event - MEDIA_DELETE_FILE
        $data = [];
        $data['id']   = $id;
        $data['name'] = PhpString::basename($file);
        $data['path'] = $file;
        $data['size'] = (file_exists($file)) ? filesize($file) : 0;

        $data['unl'] = false;
        $data['del'] = false;
        $evt = new Event('MEDIA_DELETE_FILE', $data);
        if ($evt->advise_before()) {
            $old = @filemtime($file);
            if (!file_exists(mediaFN($id, $old)) && file_exists($file)) {
                // add old revision to the attic
                $this->saver->saveOldRevision($id);
            }

            $data['unl'] = @unlink($file);
            if ($data['unl']) {
                $sizechange = 0 - $data['size'];
                addMediaLogEntry(time(), $id, DOKU_CHANGE_TYPE_DELETE, $lang['deleted'], '', null, $sizechange);

                $data['del'] = io_sweepNS($id, 'mediadir');
            }
        }
        $evt->advise_after();
        unset($evt);

        if ($data['unl'] && $data['del']) {
            return DOKU_MEDIA_DELETED | DOKU_MEDIA_EMPTY_NS;
        }

        return $data['unl'] ? DOKU_MEDIA_DELETED : 0;
    }

    /**
     * Restores an old revision of a media file
     *
     * @param string $image media id
     * @param int    $rev   revision timestamp or empty string
     * @return false|string the file's id, or false on error
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     */
    public function restore($image, $rev)
    {
        if (!$this->keepRevisions) return false;
        $image = cleanID($image);
        if (auth_quickaclcheck(mediaAclPath($image)) < AUTH_UPLOAD) return false;
        $removed = (!file_exists(mediaFN($image)) && file_exists(mediaMetaFN($image, '.changes')));
        if (!$image || (!file_exists(mediaFN($image)) && !$removed)) return false;
        if (!$rev || !file_exists(mediaFN($image, $rev))) return false;
        [, $imime, ] = mimetype($image);
        $res = $this->saver->finish(
            mediaFN($image, $rev),
            mediaFN($image),
            $image,
            $imime,
            true,
            'copy'
        );
        if (is_array($res)) {
            msg($res[0], $res[1]);
            return false;
        }
        return $res;
    }
}
