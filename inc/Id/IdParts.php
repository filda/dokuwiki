<?php

namespace dokuwiki\Id;

/**
 * Splits IDs into the namespace and the name
 */
class IdParts
{
    /**
     * Return namespacepart of a wiki ID
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $id
     * @return string|false the namespace part or false if the given ID has no namespace (root)
     */
    public static function getNamespace($id)
    {
        $pos = strrpos((string)$id, ':');
        if ($pos !== false) {
            return substr((string)$id, 0, $pos);
        }
        return false;
    }

    /**
     * Returns the ID without the namespace
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $id
     * @return string
     */
    public static function getName($id)
    {
        $pos = strrpos($id, ':');
        if ($pos !== false) {
            return substr($id, $pos + 1);
        }
        return $id;
    }

    /**
     * Returns the current namespace
     *
     * @author Nathan Fritz <fritzn@crown.edu>
     *
     * @param string $id
     * @return string
     */
    public static function getCurrentNamespace($id)
    {
        return self::getName(self::getNamespace($id));
    }

    /**
     * Returns the ID without the namespace or current namespace for 'start' pages
     *
     * @author Nathan Fritz <fritzn@crown.edu>
     *
     * @param string $id
     * @return string
     */
    public static function getNameOrNamespace($id)
    {
        global $conf;

        $p = self::getName($id);
        if (in_array($p, [$conf['start'], false, ''], true)) {
            $p = self::getCurrentNamespace($id);
            if ($p === false || $p === '') {
                return $conf['start'];
            }
        }
        return $p;
    }

    /**
     * Format an id for output to a user
     *
     * Namespaces are denoted by a trailing “:*”. The root namespace is
     * “*”. Output is escaped.
     *
     * @author Adrian Lang <lang@cosmocode.de>
     *
     * @param string $id page id
     * @return string
     */
    public static function format($id)
    {
        if (!$id || $id === ':') {
            return '*';
        }
        if (str_ends_with($id, ':')) {
            $id .= '*';
        }
        return hsc($id);
    }
}
