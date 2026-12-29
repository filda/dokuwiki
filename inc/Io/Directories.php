<?php

namespace dokuwiki\Io;

/**
 * Creates and deletes directories
 */
class Directories
{
    /**
     * Create the directory needed for the given file
     *
     * @param string $file file name
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function createFor($file)
    {
        $dir = dirname($file);
        if (!@is_dir($dir)) {
            if (!self::create($dir)) {
                msg("Creating directory $dir failed", -1);
            }
        }
    }

    /**
     * Creates a directory hierachy.
     *
     * @param string $target filename
     * @return bool
     *
     * @link    http://php.net/manual/en/function.mkdir.php
     * @author  <saint@corenova.com>
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function create($target)
    {
        global $conf;
        if (@is_dir($target) || empty($target)) return true; // best case check first
        if (file_exists($target) && !is_dir($target)) return false;
        //recursion
        if (self::create(substr($target, 0, strrpos($target, '/')))) {
            $ret = @mkdir($target); // crawl back up & create dir tree
            if ($ret && !empty($conf['dperm'])) {
                chmod($target, $conf['dperm']);
            }
            return $ret;
        }
        return false;
    }

    /**
     * Recursively delete a directory
     *
     * @param string $path
     * @param bool $removefiles defaults to false which will delete empty directories only
     * @return bool
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function delete($path, $removefiles = false)
    {
        if (!is_string($path) || $path == "") return false;
        if (!file_exists($path)) return true; // it's already gone or was never there, count as success

        if (is_dir($path) && !is_link($path)) {
            $dirs = [];
            $files = [];
            if (!$dh = @opendir($path)) return false;
            while (false !== ($f = readdir($dh))) {
                if ($f == '..' || $f == '.') continue;

                // collect dirs and files first
                if (is_dir("$path/$f") && !is_link("$path/$f")) {
                    $dirs[] = "$path/$f";
                } elseif ($removefiles) {
                    $files[] = "$path/$f";
                } else {
                    return false; // abort when non empty
                }
            }
            closedir($dh);
            // now traverse into  directories first
            foreach ($dirs as $dir) {
                if (!self::delete($dir, $removefiles)) return false; // abort on any error
            }
            // now delete files
            foreach ($files as $file) {
                if (!@unlink($file)) return false; //abort on any error
            }
            // remove self
            return @rmdir($path);
        }

        if ($removefiles) {
            return @unlink($path);
        }
        return false;
    }

    /**
     * Creates a unique temporary directory and returns
     * its path.
     *
     * @return false|string path to new directory or false
     * @throws \Exception
     *
     * @author Michael Klier <chi@chimeric.de>
     */
    public static function createTemporary()
    {
        global $conf;

        $base = $conf['tmpdir'];
        $dir = md5(uniqid(random_int(0, mt_getrandmax()), true));
        $tmpdir = $base . '/' . $dir;

        if (self::create($tmpdir)) {
            return $tmpdir;
        }
        return false;
    }
}
