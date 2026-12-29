<?php

namespace dokuwiki\Io;

use RuntimeException;
use dokuwiki\Extension\Event;

/**
 * Directories of the namespaces
 */
class Namespaces
{
    /**
     * Removes empty directories
     *
     * Sends IO_NAMESPACE_DELETED events for 'pages' and 'media' namespaces.
     * Event data:
     * $data[0]    ns: The colon separated namespace path minus the trailing page name.
     * $data[1]    ns_type: 'pages' or 'media' namespace tree.
     *
     * @param string $id - a pageid, the namespace of that id will be tried to deleted
     * @param string $basedir - the config name of the type to delete (datadir or mediadir usally)
     * @return bool - true if at least one namespace was deleted
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public static function sweep($id, $basedir = 'datadir')
    {
        global $conf;
        $types = ['datadir' => 'pages', 'mediadir' => 'media'];
        $ns_type = ($types[$basedir] ?? false);

        $delone = false;

        //scan all namespaces
        while (($id = getNS($id)) !== false) {
            $dir = $conf[$basedir] . '/' . utf8_encodeFN(str_replace(':', '/', $id));

            //try to delete dir else return
            if (@rmdir($dir)) {
                if ($ns_type !== false) {
                    $data = [$id, $ns_type];
                    $delone = true; // we deleted at least one dir
                    Event::createAndTrigger('IO_NAMESPACE_DELETED', $data);
                }
            } else {
                return $delone;
            }
        }
        return $delone;
    }

    /**
     * Create missing namespace directories and send the IO_NAMESPACE_CREATED events
     * in the order of directory creation. (Parent directories first.)
     *
     * Event data:
     * $data[0]    ns: The colon separated namespace path minus the trailing page name.
     * $data[1]    ns_type: 'pages' or 'media' namespace tree.
     *
     * @param string $id page id
     * @param string $ns_type 'pages' or 'media'
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public static function create($id, $ns_type = 'pages')
    {
        // verify ns_type
        $types = ['pages' => 'wikiFN', 'media' => 'mediaFN'];
        if (!isset($types[$ns_type])) {
            throw new RuntimeException('Bad $ns_type parameter for io_createNamespace().');
        }
        // refuse to create excessively deep hierarchies #4613
        if (substr_count($id, ':') >= 128) {
            throw new RuntimeException('Refusing to create nested namespace hierarchy deeper than 128 levels');
        }

        // make event list
        $missing = [];
        $ns_stack = explode(':', $id);
        $ns = $id;
        $tmp = dirname($file = call_user_func($types[$ns_type], $ns));
        while (!@is_dir($tmp) && (!file_exists($tmp) || is_dir($tmp))) {
            array_pop($ns_stack);
            $ns = implode(':', $ns_stack);
            if (strlen($ns) == 0) {
                break;
            }
            $missing[] = $ns;
            $tmp = dirname(call_user_func($types[$ns_type], $ns));
        }
        // make directories
        Directories::createFor($file);
        // send the events
        $missing = array_reverse($missing); // inside out
        foreach ($missing as $ns) {
            $data = [$ns, $ns_type];
            Event::createAndTrigger('IO_NAMESPACE_CREATED', $data);
        }
    }
}
