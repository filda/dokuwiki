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
     * @return string|false the namespace part or false if the given ID has no namespace (root)
     */
    public static function getNamespace(string $id): string|false
    {
        $pos = strrpos($id, ':');
        return $pos === false ? false : substr($id, 0, $pos);
    }

    /**
     * Returns the ID without the namespace
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getName(string $id): string
    {
        $pos = strrpos($id, ':');
        return $pos === false ? $id : substr($id, $pos + 1);
    }

    /**
     * Returns the current namespace
     *
     * @author Nathan Fritz <fritzn@crown.edu>
     *
     * @return string|false the last part of the namespace or false if the given ID has no namespace (root)
     */
    public static function getCurrentNamespace(string $id): string|false
    {
        $namespace = self::getNamespace($id);
        return $namespace === false ? false : self::getName($namespace);
    }

    /**
     * Returns the ID without the namespace or current namespace for 'start' pages
     *
     * @author Nathan Fritz <fritzn@crown.edu>
     *
     * @param string $start the name of the start pages
     */
    public static function getNameOrNamespace(string $id, string $start): string
    {
        $name = self::getName($id);
        if ($name === $start || $name === '') {
            $name = (string)self::getCurrentNamespace($id);
        }
        return $name === '' ? $start : $name;
    }

    /**
     * Format an id for output to a user
     *
     * Namespaces are denoted by a trailing “:*”. The root namespace is
     * “*”. Output is escaped.
     *
     * @author Adrian Lang <lang@cosmocode.de>
     */
    public static function format(string $id): string
    {
        if (!$id || $id === ':') {
            return '*';
        }
        return hsc(str_ends_with($id, ':') ? $id . '*' : $id);
    }
}
