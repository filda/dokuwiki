<?php

namespace dokuwiki\File;

use RuntimeException;
use dokuwiki\Utf8\Sort;

/**
 * Walks through the files and directories below a base directory
 */
class DirectoryWalker
{
    /**
     * Recurse directory
     *
     * This function recurses into a given base directory
     * and calls the supplied function for each file and directory
     *
     * @param   array    &$data The results of the search are stored here
     * @param   string    $base Where to start the search
     * @param   callable  $func Callback (function name or array with object,method)
     * @param   array     $opts option array will be given to the Callback
     * @param   string    $dir  Current directory beyond $base
     * @param   int       $lvl  Recursion Level
     * @param   mixed     $sort 'natural' to use natural order sorting (default);
     *                          'date' to sort by filemtime; leave empty to skip sorting.
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function walk(&$data, $base, $func, $opts, $dir = '', $lvl = 1, $sort = 'natural')
    {
        $dirs   = [];
        $files  = [];
        $filepaths = [];

        // safeguard against runaways #1452
        if ($base == '' || $base == '/') {
            throw new RuntimeException('No valid $base passed to search() - possible misconfiguration or bug');
        }

        //read in directories and files
        $dh = @opendir($base . '/' . $dir);
        if (!$dh) return;
        while (($file = readdir($dh)) !== false) {
            if (preg_match('/^[\._]/', $file)) continue; //skip hidden files and upper dirs
            if (is_dir($base . '/' . $dir . '/' . $file)) {
                $dirs[] = $dir . '/' . $file;
                continue;
            }
            $files[] = $dir . '/' . $file;
            $filepaths[] = $base . '/' . $dir . '/' . $file;
        }
        closedir($dh);
        if (!empty($sort)) {
            if ($sort == 'date') {
                @array_multisort(array_map(filemtime(...), $filepaths), SORT_NUMERIC, SORT_DESC, $files);
            } else /* natural */ {
                Sort::asortFN($files);
            }
            Sort::asortFN($dirs);
        }

        //give directories to userfunction then recurse
        foreach ($dirs as $dir) {
            if (call_user_func_array($func, [&$data, $base, $dir, 'd', $lvl, $opts])) {
                self::walk($data, $base, $func, $opts, $dir, $lvl + 1, $sort);
            }
        }
        //now handle the files
        foreach ($files as $file) {
            call_user_func_array($func, [&$data, $base, $file, 'f', $lvl, $opts]);
        }
    }
}
