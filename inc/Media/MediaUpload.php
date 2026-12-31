<?php

namespace dokuwiki\Media;

/**
 * Takes the uploaded media files from the request
 */
class MediaUpload
{
    /**
     * Handle file uploads via XMLHttpRequest
     *
     * @param string   $ns   target namespace
     * @param null|int $auth deprecated and ignored, the ACL is re-checked against
     *                       the resolved target id
     * @return false|string false on error, id of the new file on success
     */
    public static function uploadXhr($ns, $auth = null)
    {
        if (!checkSecurityToken()) return false;
        global $INPUT;

        $id = $INPUT->get->str('qqfile');
        [$ext, $mime] = mimetype($id);
        $input = fopen("php://input", "r");
        if (!($tmp = io_mktmpdir())) return false;
        $path = $tmp . '/' . md5($id); // NOSONAR only a file name
        $target = fopen($path, "w");
        $realSize = stream_copy_to_stream($input, $target);
        fclose($target);
        fclose($input);
        if ($INPUT->server->has('CONTENT_LENGTH') && ($realSize != $INPUT->server->int('CONTENT_LENGTH'))) {
            unlink($path);
            return false;
        }

        $target = cleanID($ns . ':' . $id);
        $res = MediaSaver::save(
            ['name' => $path, 'mime' => $mime, 'ext'  => $ext],
            $target,
            ($INPUT->get->str('ow') == 'true'),
            auth_quickaclcheck(mediaAclPath($target)),
            'copy'
        );
        unlink($path);
        if ($tmp) io_rmdir($tmp, true);
        if (is_array($res)) {
            msg($res[0], $res[1]);
            return false;
        }
        return $res;
    }

    /**
     * Handles media file uploads
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Michael Klier <chi@chimeric.de>
     *
     * @param string     $ns    target namespace
     * @param null|int   $auth  deprecated and ignored, the ACL is re-checked
     *                          against the resolved target id
     * @param bool|array $file  $_FILES member, $_FILES['upload'] if false
     * @return false|string false on error, id of the new file on success
     */
    public static function upload($ns, $auth = null, $file = false)
    {
        if (!checkSecurityToken()) return false;
        global $lang;
        global $INPUT;

        // get file and id
        $id   = $INPUT->post->str('mediaid');
        if (!$file) $file = $_FILES['upload'];
        if (empty($id)) $id = $file['name'];

        // check for errors (messages are done in lib/exe/mediamanager.php)
        if ($file['error']) return false;

        // check extensions
        [$fext, $fmime] = mimetype($file['name']);
        [$iext, $imime] = mimetype($id);
        if ($fext && !$iext) {
            // no extension specified in id - read original one
            $id   .= '.' . $fext;
            $imime = $fmime;
        } elseif ($fext && $fext != $iext) {
            // extension was changed, print warning
            msg(sprintf($lang['mediaextchange'], $fext, $iext));
        }

        $target = cleanID($ns . ':' . $id);
        $res = MediaSaver::save(
            [
                'name' => $file['tmp_name'],
                'mime' => $imime,
                'ext' => $iext
            ],
            $target,
            $INPUT->post->bool('ow'),
            auth_quickaclcheck(mediaAclPath($target)),
            'copy_uploaded_file'
        );
        if (is_array($res)) {
            msg($res[0], $res[1]);
            return false;
        }
        return $res;
    }

    /**
     * An alternative to move_uploaded_file that copies
     *
     * Using copy, makes sure any setgid bits on the media directory are honored
     *
     * @see   move_uploaded_file()
     *
     * @param string $from
     * @param string $to
     * @return bool
     */
    public static function copyUploadedFile($from, $to)
    {
        if (!is_uploaded_file($from)) return false;
        $ok = copy($from, $to);
        @unlink($from);
        return $ok;
    }
}
