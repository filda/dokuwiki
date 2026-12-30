<?php

/**
 * DokuWiki search functions
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\File\DirectoryWalker;
use dokuwiki\File\MediaCollector;
use dokuwiki\File\MediaFile;
use dokuwiki\File\PageCollector;
use dokuwiki\File\PathId;
use dokuwiki\Utf8\Sort;

/**
 * Recurse directory
 *
 * This function recurses into a given base directory
 * and calls the supplied function for each file and directory
 *
 * @param   array    &$data The results of the search are stored here
 * @param   string    $base Where to start the search
 * @param   callable  $func Callback (function name or array with object,method)
 * @param   mixed     $opts option array will be given to the Callback
 * @param   string    $dir  Current directory beyond $base
 * @param   int       $lvl  Recursion Level
 * @param   mixed     $sort 'natural' to use natural order sorting (default);
 *                          'date' to sort by filemtime; leave empty to skip sorting.
 * @return  void
 * @author  Andreas Gohr <andi@splitbrain.org>
 */
function search(&$data, $base, $func, $opts, $dir = '', $lvl = 1, $sort = 'natural')
{
    (new DirectoryWalker((string)$base, $func, $opts, $sort))->walk($data, (string)$dir, (int)$lvl);
}

/**
 * The following functions are userfunctions to use with the search
 * function above. This function is called for every found file or
 * directory. When a directory is given to the function it has to
 * decide if this directory should be traversed (true) or not (false)
 * The function has to accept the following parameters:
 *
 * array &$data  - Reference to the result data structure
 * string $base  - Base usually $conf['datadir']
 * string $file  - current file or directory relative to $base
 * string $type  - Type either 'd' for directory or 'f' for file
 * int    $lvl   - Current recursion depht
 * array  $opts  - option array as given to search()
 *
 * return values for files are ignored
 *
 * All functions should check the ACL for document READ rights
 * namespaces (directories) are NOT checked (when sneaky_index is 0) as this
 * would break the recursion (You can have an nonreadable dir over a readable
 * one deeper nested) also make sure to check the file type (for example
 * in case of lockfiles).
 */

/**
 * Searches for pages beginning with the given query
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_qsearch(&$data, $base, $file, $type, $lvl, $opts)
{
    return PageCollector::fromConfig()->startsWith($data, $base, $file, $type, $lvl, (array)$opts);
}

/**
 * Build the browsable index of pages
 *
 * $opts['ns'] is the currently viewed namespace
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_index(&$data, $base, $file, $type, $lvl, $opts)
{
    return PageCollector::fromConfig()->index($data, $base, $file, $type, $lvl, (array)$opts);
}

/**
 * List all namespaces
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_namespaces(&$data, $base, $file, $type, $lvl, $opts)
{
    return PageCollector::fromConfig()->namespaces($data, $base, $file, $type, $lvl);
}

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
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_media(&$data, $base, $file, $type, $lvl, $opts)
{
    return MediaCollector::fromConfig()->media($data, $base, $file, $type, $lvl, (array)$opts);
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
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_mediafiles(&$data, $base, $file, $type, $lvl, $opts)
{
    return MediaCollector::fromConfig()->mediaFiles($data, $base, $file, $type, $lvl, (array)$opts);
}

/**
 * This function just lists documents (for RSS namespace export)
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_list(&$data, $base, $file, $type, $lvl, $opts)
{
    return PageCollector::fromConfig()->listNamespace($data, $base, $file, $type);
}

/**
 * Quicksearch for searching matching pagenames
 *
 * $opts['query'] is the search query
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_pagename(&$data, $base, $file, $type, $lvl, $opts)
{
    return PageCollector::fromConfig()->nameContains($data, $base, $file, $type, $lvl, (array)$opts);
}

/**
 * Just lists all documents
 *
 * $opts['depth']   recursion level, 0 for all
 * $opts['hash']    do md5 sum of content?
 * $opts['skipacl'] list everything regardless of ACL
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param mixed[] $data
 * @param string $base
 * @param string $file
 * @param string $type
 * @param integer $lvl
 * @param array<string, scalar|null>|null $opts
 *
 * @return bool
 */
function search_allpages(&$data, $base, $file, $type, $lvl, $opts)
{
    return PageCollector::fromConfig()->allPages($data, $base, $file, $type, $lvl, (array)$opts);
}

/* ------------- helper functions below -------------- */

/**
 * fulltext sort
 *
 * Callback sort function for use with usort to sort the data
 * structure created by search_fulltext. Sorts descending by count
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param array{id: string, count: int} $a
 * @param array{id: string, count: int} $b
 *
 * @return int
 */
function sort_search_fulltext($a, $b)
{
    if ($a['count'] > $b['count']) {
        return -1;
    }
    if ($a['count'] < $b['count']) {
        return 1;
    }
    return Sort::strcmp($a['id'], $b['id']);
}

/**
 * translates a document path to an ID
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $path
 * @param bool $keeptxt
 *
 * @return string
 */
function pathID($path, $keeptxt = false)
{
    return PathId::fromPath((string)$path, (bool)$keeptxt);
}

/**
 * This is a very universal callback for the search() function, replacing
 * many of the former individual functions at the cost of a more complex
 * setup.
 *
 * How the function behaves, depends on the options passed in the $opts
 * array, where the following settings can be used.
 *
 * depth      int     recursion depth. 0 for unlimited                       (default: 0)
 * keeptxt    bool    keep .txt extension for IDs                            (default: false)
 * listfiles  bool    include files in listing                               (default: false)
 * listdirs   bool    include namespaces in listing                          (default: false)
 * pagesonly  bool    restrict files to pages                                (default: false)
 * skipacl    bool    do not check for READ permission                       (default: false)
 * sneakyacl  bool    don't recurse into nonreadable dirs                    (default: false)
 * hash       bool    create MD5 hash for files                              (default: false)
 * meta       bool    return file metadata                                   (default: false)
 * filematch  string  match files against this regexp                        (default: '', so accept everything)
 * idmatch    string  match full ID against this regexp                      (default: '', so accept everything)
 * dirmatch   string  match directory against this regexp when adding        (default: '', so accept everything)
 * nsmatch    string  match namespace against this regexp when adding        (default: '', so accept everything)
 * recmatch   string  match directory against this regexp when recursing     (default: '', so accept everything)
 * showmsg    bool    warn about non-ID files                                (default: false)
 * showhidden bool    show hidden files(e.g. by hidepages config) too        (default: false)
 * firsthead  bool    return first heading for pages                         (default: false)
 *
 * @param mixed[] &$data  - Reference to the result data structure
 * @param string $base  - Base usually $conf['datadir']
 * @param string $file  - current file or directory relative to $base
 * @param string $type  - Type either 'd' for directory or 'f' for file
 * @param int    $lvl   - Current recursion depht
 * @param array<string, scalar|null>|null $opts  - option array as given to search()
 * @return bool if this directory should be traversed (true) or not (false)
 *              return value is ignored for files
 *
 * @author Andreas Gohr <gohr@cosmocode.de>
 */
function search_universal(&$data, $base, $file, $type, $lvl, $opts)
{
    return PageCollector::fromConfig()->universal($data, $base, $file, $type, $lvl, (array)$opts);
}

//Setup VIM: ex: et ts=4 :
