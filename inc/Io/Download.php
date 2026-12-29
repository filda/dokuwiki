<?php

namespace dokuwiki\Io;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Utf8\PhpString;

/**
 * Downloads files
 */
class Download
{
    /**
     * downloads a file from the net and saves it
     *
     * if $useAttachment is false,
     * - $file is the full filename to save the file, incl. path
     * - if successful will return true, false otherwise
     *
     * if $useAttachment is true,
     * - $file is the directory where the file should be saved
     * - if successful will return the name used for the saved file, false otherwise
     *
     * @param string $url url to download
     * @param string $file path to file or directory where to save
     * @param bool $useAttachment true: try to use name of download, uses otherwise $defaultName
     *                            false: uses $file as path to file
     * @param string $defaultName fallback for if using $useAttachment
     * @param int $maxSize maximum file size
     * @return bool|string          if failed false, otherwise true or the name of the file in the given dir
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Chris Smith <chris@jalakai.co.uk>
     */
    public static function toFile($url, $file, $useAttachment = false, $defaultName = '', $maxSize = 2_097_152)
    {
        global $conf;
        $http = new DokuHTTPClient();
        $http->max_bodysize = $maxSize;
        $http->timeout = 25; //max. 25 sec
        $http->keep_alive = false; // we do single ops here, no need for keep-alive

        $data = $http->get($url);
        if (!$data) return false;

        $name = '';
        if ($useAttachment) {
            if (isset($http->resp_headers['content-disposition'])) {
                $content_disposition = $http->resp_headers['content-disposition'];
                $match = [];
                if (
                    is_string($content_disposition) &&
                    preg_match('/attachment;\s*filename\s*=\s*"([^"]*)"/i', $content_disposition, $match)
                ) {
                    $name = PhpString::basename($match[1]);
                }
            }

            if (!$name) {
                if (!$defaultName) return false;
                $name = $defaultName;
            }

            $file .= $name;
        }

        $fileexists = file_exists($file);
        $fp = @fopen($file, "w");
        if (!$fp) return false;
        fwrite($fp, $data);
        fclose($fp);
        if (!$fileexists && $conf['fperm']) {
            chmod($file, $conf['fperm']);
        }
        if ($useAttachment) return $name;
        return true;
    }
}
