<?php

namespace dokuwiki\Media;

/**
 * Files that belong to an audio or a video
 */
class AudioVideo
{
    /**
     * Return other media files with the same base name
     * but different extensions.
     *
     * @param string   $src     - ID of media file
     * @param string[] $exts    - alternative extensions to find other files for
     * @return array            - array(mime type => file ID)
     *
     * @author Anika Henke <anika@selfthinker.org>
     */
    public static function getAlternativeFiles($src, $exts)
    {

        $files = [];
        [$srcExt, /* srcMime */] = mimetype($src);
        $filebase = substr($src, 0, -1 * (strlen($srcExt) + 1));

        foreach ($exts as $ext) {
            $fileid = $filebase . '.' . $ext;
            $file = mediaFN($fileid);
            if (file_exists($file)) {
                [/* fileExt */, $fileMime] = mimetype($file);
                $files[$fileMime] = $fileid;
            }
        }
        return $files;
    }

    /**
     * Check if video/audio is supported to be embedded.
     *
     * @param string $mime      - mimetype of media file
     * @param string $type      - type of media files to check ('video', 'audio', or null for all)
     * @return boolean
     *
     * @author Anika Henke <anika@selfthinker.org>
     */
    public static function isSupported($mime, $type = null)
    {
        $supportedAudio = [
            'ogg' => 'audio/ogg',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav'
        ];
        $supportedVideo = [
            'webm' => 'video/webm',
            'ogv' => 'video/ogg',
            'mp4' => 'video/mp4'
        ];
        if ($type == 'audio') {
            $supportedAv = $supportedAudio;
        } elseif ($type == 'video') {
            $supportedAv = $supportedVideo;
        } else {
            $supportedAv = array_merge($supportedAudio, $supportedVideo);
        }
        return in_array($mime, $supportedAv);
    }

    /**
     * Return track media files with the same base name
     * but extensions that indicate kind and lang.
     * ie for foo.webm search foo.sub.lang.vtt, foo.cap.lang.vtt...
     *
     * @param string   $src     - ID of media file
     * @return array            - array(mediaID => array( kind, srclang ))
     *
     * @author Schplurtz le Déboulonné <Schplurtz@laposte.net>
     */
    public static function getTrackFiles($src)
    {
        $kinds = [
            'sub' => 'subtitles',
            'cap' => 'captions',
            'des' => 'descriptions',
            'cha' => 'chapters',
            'met' => 'metadata'
        ];

        $files = [];
        $re = '/\\.(sub|cap|des|cha|met)\\.([^.]+)\\.vtt$/';
        $baseid = pathinfo($src, PATHINFO_FILENAME);
        $pattern = mediaFN($baseid) . '.*.*.vtt';
        $list = glob($pattern);
        foreach ($list as $track) {
            if (preg_match($re, $track, $matches)) {
                $files[$baseid . '.' . $matches[1] . '.' . $matches[2] . '.vtt'] = [$kinds[$matches[1]], $matches[2]];
            }
        }
        return $files;
    }
}
