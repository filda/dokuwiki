<?php

namespace dokuwiki\Rendering;

use dokuwiki\Cache\CacheInstructions;

/**
 * Caches the render instructions of files
 */
class InstructionCache
{
    /**
     * Returns the render instructions for a file
     *
     * Uses and creates a serialized cache file
     *
     * @param string $file filename, path to file
     * @param bool $cacheonly
     * @param string $id page id
     * @param string|null $syntax syntax flavour to parse under; null uses the
     *     configured $conf['syntax']. See p_get_instructions().
     * @return array|null
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function get($file, $cacheonly = false, $id = '', $syntax = null)
    {
        static $run = null;
        if (is_null($run)) $run = [];

        // The in-request memo and the on-disk cache are both keyed on $syntax so
        // the same file rendered under two syntaxes in one request (e.g. a plugin
        // forcing 'dw' on a doc whose configured syntax is 'md') does not collide.
        $runKey = $file . '|' . ($syntax ?? '');

        $cache = new CacheInstructions($id, $file, $syntax);
        if ($cacheonly || $cache->useCache() || (isset($run[$runKey]) && !defined('DOKU_UNITTEST'))) {
            return $cache->retrieveCache();
        }

        if (file_exists($file)) {
            // no cache - do some work
            $ins = InstructionParser::parse(io_readWikiPage($file, $id), $syntax);
            if ($cache->storeCache($ins)) {
                $run[$runKey] = true; // we won't rebuild these instructions in the same run again
            } else {
                msg('Unable to save cache file. Hint: disk full; file permissions; safe_mode setting.', -1);
            }
            return $ins;
        }

        return null;
    }
}
