<?php

namespace dokuwiki\File;

use JpegMeta;
use dokuwiki\Utf8\PhpString;

/**
 * Callbacks for the DirectoryWalker, they collect media files
 */
class MediaCollector
{
    /**
     * List all mediafiles in a namespace
     *   $opts['depth']     recursion level, 0 for all
     *   $opts['showmsg']   shows message if invalid media id is used
     *   $opts['skipacl']   skip acl checking
     *   $opts['pattern']   check given pattern
     *   $opts['hash']      add hashes to result list
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param array $data
     * @param string $base
     * @param string $file
     * @param string $type
     * @param integer $lvl
     * @param array $opts
     *
     * @return bool
     */
    public static function media(&$data, $base, $file, $type, $lvl, $opts)
    {
        //we do nothing with directories
        if ($type == 'd') {
            if (empty($opts['depth'])) return true; // recurse forever
            $depth = substr_count($file, '/');
            if ($depth >= $opts['depth']) return false; // depth reached
            return true;
        }

        $info         = [];
        $info['id']   = PathId::fromPath($file, true);
        if ($info['id'] !== cleanID($info['id'])) {
            if (!empty($opts['showmsg']))
                msg(hsc($info['id']) . ' is not a valid file name for DokuWiki - skipped', -1);
            return false; // skip non-valid files
        }

        //check ACL for namespace (we have no ACL for mediafiles)
        $info['perm'] = auth_quickaclcheck(mediaAclPath($info['id']));
        if (empty($opts['skipacl']) && $info['perm'] < AUTH_READ) {
            return false;
        }

        //check pattern filter
        if (!empty($opts['pattern']) && !@preg_match($opts['pattern'], $info['id'])) {
            return false;
        }

        $info['file']     = PhpString::basename($file);
        $info['size']     = filesize($base . '/' . $file);
        $info['mtime']    = filemtime($base . '/' . $file);
        $info['writable'] = is_writable($base . '/' . $file);
        if (preg_match("/\.(jpe?g|gif|png)$/", $file)) {
            $info['isimg'] = true;
            $info['meta']  = new JpegMeta($base . '/' . $file);
        } else {
            $info['isimg'] = false;
        }
        if (!empty($opts['hash'])) {
            $info['hash'] = md5(io_readFile(mediaFN($info['id']), false));
        }

        $data[] = $info;

        return false;
    }

    /**
     * List all mediafiles in a namespace
     *   $opts['depth']     recursion level, 0 for all
     *   $opts['showmsg']   shows message if invalid media id is used
     *   $opts['skipacl']   skip acl checking
     *   $opts['pattern']   check given pattern
     *   $opts['hash']      add hashes to result list
     *
     * @todo This is a temporary copy of search_media returning a list of MediaFile intances
     *
     * @param array $data
     * @param string $base
     * @param string $file
     * @param string $type
     * @param integer $lvl
     * @param array $opts
     *
     * @return bool
     */
    public static function mediaFiles(&$data, $base, $file, $type, $lvl, $opts)
    {

        //we do nothing with directories
        if ($type == 'd') {
            if (empty($opts['depth'])) return true; // recurse forever
            $depth = substr_count($file, '/');
            if ($depth >= $opts['depth']) return false; // depth reached
            return true;
        }

        $id   = PathId::fromPath($file, true);
        if ($id != cleanID($id)) {
            if ($opts['showmsg'])
                msg(hsc($id) . ' is not a valid file name for DokuWiki - skipped', -1);
            return false; // skip non-valid files
        }

        //check ACL for namespace (we have no ACL for mediafiles)
        $info['perm'] = auth_quickaclcheck(mediaAclPath($id));
        if (empty($opts['skipacl']) && $info['perm'] < AUTH_READ) {
            return false;
        }

        //check pattern filter
        if (!empty($opts['pattern']) && !@preg_match($opts['pattern'], $id)) {
            return false;
        }

        $data[] = new MediaFile($id);
        return false;
    }
}
