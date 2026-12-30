<?php

namespace dokuwiki\Rendering;

use dokuwiki\Cache\CacheInstructions;

/**
 * Caches the render instructions of files
 *
 * The object remembers what it stored, use the same one during the whole request.
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
class InstructionCache
{
    /** @var array<string, true> Files that were already parsed */
    private array $stored = [];

    /**
     * @param bool $parseOnce Use the cache for files that were already parsed, even if it is outdated
     */
    public function __construct(private readonly bool $parseOnce = true)
    {
    }

    /**
     * @param string      $file      File name
     * @param bool        $cacheOnly Never parse the file
     * @param string      $id        Page ID
     * @param string|null $syntax    Syntax flavour to parse under, null for the configured one
     * @return array<mixed>|null
     */
    public function get(string $file, bool $cacheOnly = false, string $id = '', ?string $syntax = null): ?array
    {
        // the syntax is a part of the key, one file may be parsed under two of them
        $key = $file . '|' . $syntax;

        $cache = new CacheInstructions($id, $file, $syntax);
        if ($cacheOnly || $cache->useCache() || isset($this->stored[$key])) {
            /** @var array<mixed>|false $instructions */
            $instructions = $cache->retrieveCache();
            return is_array($instructions) ? $instructions : null;
        }
        if (!file_exists($file)) {
            return null;
        }

        $instructions = p_get_instructions(io_readWikiPage($file, $id), $syntax);
        if (!$cache->storeCache($instructions)) {
            msg('Unable to save cache file. Hint: disk full; file permissions; safe_mode setting.', -1);
        } elseif ($this->parseOnce) {
            $this->stored[$key] = true;
        }
        return $instructions;
    }
}
