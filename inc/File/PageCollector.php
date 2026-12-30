<?php

namespace dokuwiki\File;

use dokuwiki\Utf8\PhpString;

/**
 * Callbacks for the DirectoryWalker, they collect pages, files and namespaces
 */
class PageCollector
{
    /**
     * Searches for pages beginning with the given query
     *
     * @author Andreas Gohr <andi@splitbrain.org>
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
    public static function startsWith(&$data, $base, $file, $type, $lvl, $opts)
    {
        $opts = [
            'idmatch'   => '(^|:)' . preg_quote($opts['query'], '/') . '/',
            'listfiles' => true,
            'pagesonly' => true
        ];
        return self::universal($data, $base, $file, $type, $lvl, $opts);
    }

    /**
     * Build the browsable index of pages
     *
     * $opts['ns'] is the currently viewed namespace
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
    public static function index(&$data, $base, $file, $type, $lvl, $opts)
    {
        global $conf;
        $ns = $opts['ns'] ?? '';
        $opts = [
            'pagesonly' => true,
            'listdirs' => true,
            'listfiles' => empty($opts['nofiles']),
            'sneakyacl' => $conf['sneaky_index'],
            // Hacky, should rather use recmatch
            'depth' => preg_match('#^' . preg_quote($file, '#') . '(/|$)#', '/' . $ns) ? 0 : -1,
        ];

        return self::universal($data, $base, $file, $type, $lvl, $opts);
    }

    /**
     * List all namespaces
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
    public static function namespaces(&$data, $base, $file, $type, $lvl, $opts)
    {
        $opts = ['listdirs' => true];
        return self::universal($data, $base, $file, $type, $lvl, $opts);
    }

    /**
     * This function just lists documents (for RSS namespace export)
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
    public static function listNamespace(&$data, $base, $file, $type, $lvl, $opts)
    {
        //we do nothing with directories
        if ($type == 'd') return false;
        //only search txt files
        if (str_ends_with($file, '.txt')) {
            //check ACL
            $id = PathId::fromPath($file);
            if (auth_quickaclcheck($id) < AUTH_READ) {
                return false;
            }
            $data[]['id'] = $id;
        }
        return false;
    }

    /**
     * Quicksearch for searching matching pagenames
     *
     * $opts['query'] is the search query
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
    public static function nameContains(&$data, $base, $file, $type, $lvl, $opts)
    {
        //we do nothing with directories
        if ($type == 'd') return true;
        //only search txt files
        if (!str_ends_with($file, '.txt')) return true;

        //simple stringmatching
        if (!empty($opts['query'])) {
            if (str_contains($file, (string) $opts['query'])) {
                //check ACL
                $id = PathId::fromPath($file);
                if (auth_quickaclcheck($id) < AUTH_READ) {
                    return false;
                }
                $data[]['id'] = $id;
            }
        }
        return true;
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
     * @param array $data
     * @param string $base
     * @param string $file
     * @param string $type
     * @param integer $lvl
     * @param array $opts
     *
     * @return bool
     */
    public static function allPages(&$data, $base, $file, $type, $lvl, $opts)
    {
        if (($opts['depth'] ?? 0) > 0) {
            $parts = explode('/', ltrim($file, '/'));
            if (
                ($type == 'd' && count($parts) >= $opts['depth'])
                || ($type != 'd' && count($parts) > $opts['depth'])
            ) {
                return false; // depth reached
            }
        }

        //we do nothing with directories
        if ($type == 'd') {
            return true;
        }

        //only search txt files
        if (!str_ends_with($file, '.txt')) return true;

        $item = [];
        $item['id']   = PathId::fromPath($file);
        if (empty($opts['skipacl']) && auth_quickaclcheck($item['id']) < AUTH_READ) {
            return false;
        }

        $item['rev']   = filemtime($base . '/' . $file);
        $item['mtime'] = $item['rev'];
        $item['size']  = filesize($base . '/' . $file);
        if (!empty($opts['hash'])) {
            $item['hash'] = md5(trim(rawWiki($item['id'])));
        }

        $data[] = $item;
        return true;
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
     * @param array &$data  - Reference to the result data structure
     * @param string $base  - Base usually $conf['datadir']
     * @param string $file  - current file or directory relative to $base
     * @param string $type  - Type either 'd' for directory or 'f' for file
     * @param int    $lvl   - Current recursion depht
     * @param array  $opts  - option array as given to search()
     * @return bool if this directory should be traversed (true) or not (false)
     *              return value is ignored for files
     *
     * @author Andreas Gohr <gohr@cosmocode.de>
     */
    public static function universal(&$data, $base, $file, $type, $lvl, $opts)
    {
        $item   = [];
        $return = true;

        // get ID and check if it is a valid one
        $item['id'] = PathId::fromPath($file, ($type == 'd' || !empty($opts['keeptxt'])));
        if ($item['id'] !== cleanID($item['id'])) {
            if (!empty($opts['showmsg'])) {
                msg(hsc($item['id']) . ' is not a valid file name for DokuWiki - skipped', -1);
            }
            return false; // skip non-valid files
        }
        $item['ns']  = getNS($item['id']);

        if ($type == 'd') {
            // decide if to recursion into this directory is wanted
            if (empty($opts['depth'])) {
                $return = true; // recurse forever
            } else {
                $depth = substr_count($file, '/');
                if ($depth >= $opts['depth']) {
                    $return = false; // depth reached
                } else {
                    $return = true;
                }
            }

            if ($return) {
                $match = empty($opts['recmatch']) || preg_match('/' . $opts['recmatch'] . '/', $file);
                if (!$match) {
                    return false; // doesn't match
                }
            }
        }

        // check ACL
        if (empty($opts['skipacl'])) {
            if ($type == 'd') {
                $item['perm'] = auth_quickaclcheck($item['id'] . ':*');
            } else {
                $item['perm'] = auth_quickaclcheck($item['id']); //FIXME check namespace for media files
            }
        } else {
            $item['perm'] = AUTH_DELETE;
        }

        // are we done here maybe?
        if ($type == 'd') {
            if (empty($opts['listdirs'])) return $return;
            //neither list nor recurse forbidden items:
            if (empty($opts['skipacl']) && !empty($opts['sneakyacl']) && $item['perm'] < AUTH_READ) return false;
            if (!empty($opts['dirmatch']) && !preg_match('/' . $opts['dirmatch'] . '/', $file)) return $return;
            if (!empty($opts['nsmatch']) && !preg_match('/' . $opts['nsmatch'] . '/', $item['ns'])) return $return;
        } else {
            if (empty($opts['listfiles'])) return $return;
            if (empty($opts['skipacl']) && $item['perm'] < AUTH_READ) return $return;
            if (!empty($opts['pagesonly']) && !str_ends_with($file, '.txt')) return $return;
            if (empty($opts['showhidden']) && isHiddenPage($item['id'])) return $return;
            if (!empty($opts['filematch']) && !preg_match('/' . $opts['filematch'] . '/', $file)) return $return;
            if (!empty($opts['idmatch']) && !preg_match('/' . $opts['idmatch'] . '/', $item['id'])) return $return;
        }

        // still here? prepare the item
        $item['type']  = $type;
        $item['level'] = $lvl;
        $item['open']  = $return;

        if (!empty($opts['meta'])) {
            $item['file']       = PhpString::basename($file);
            $item['size']       = filesize($base . '/' . $file);
            $item['mtime']      = filemtime($base . '/' . $file);
            $item['rev']        = $item['mtime'];
            $item['writable']   = is_writable($base . '/' . $file);
            $item['executable'] = is_executable($base . '/' . $file);
        }

        if ($type == 'f') {
            if (!empty($opts['hash'])) $item['hash'] = md5(io_readFile($base . '/' . $file, false));
            if (!empty($opts['firsthead'])) {
                $item['title'] = p_get_first_heading($item['id'], METADATA_DONT_RENDER);
            }
        }

        // finally add the item
        $data[] = $item;
        return $return;
    }
}
