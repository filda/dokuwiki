<?php

namespace dokuwiki\Metadata;

use dokuwiki\Cache\CacheRenderer;

/**
 * Reads and changes the metadata of pages
 *
 * The object remembers which pages it rendered, use the same one during the whole request.
 *
 * @author Esther Brunner <esther@kaffeehaus.ch>
 * @author Michael Hamann <michael@content-space.de>
 * @author Michael Klier <chi@chimeric.de>
 */
class PageMetadata
{
    /** Keys whose value must be an array, the passed subkeys are merged */
    private const PROTECTED_KEYS = ['description', 'date', 'contributor'];

    /** @var array<array-key, true> Pages that were already rendered */
    private array $rendered = [];

    private bool $isRendering = false;

    /**
     * @param int  $renderLimit      How many pages may be rendered during one request
     * @param bool $rememberRendered Render each page only once and count it for the limit
     */
    public function __construct(private readonly int $renderLimit, private readonly bool $rememberRendered = true)
    {
    }

    /**
     * @param string $id     Page ID
     * @param string $key    Key of the value, separate hierarchies by " " like "date created", empty for everything
     * @param int    $render METADATA_* flags
     */
    public function get(string $id, string $key, int $render): mixed
    {
        $meta = $this->read($id);

        // rendering reads metadata again
        if (!$this->isRendering && $render !== METADATA_DONT_RENDER) {
            $this->isRendering = true;
            try {
                $meta = $this->update($id, $meta, $render);
            } finally {
                $this->isRendering = false;
            }
        }

        $value = $meta['current'] ?? null;
        foreach (preg_split('/\s+/', $key, 2, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            if (!is_array($value) || !isset($value[$part])) {
                return null;
            }
            $value = $value[$part];
        }
        return $value;
    }

    /**
     * @param string               $id         Page ID
     * @param array<mixed> $data       Values to set
     * @param bool                 $render     Render the metadata first
     * @param bool                 $persistent Keep the values when the metadata is rendered again
     */
    public function set(string $id, array $data, bool $render = false, bool $persistent = true): bool
    {
        global $METADATA_RENDERERS;

        // if there is currently a renderer change the data in the renderer instead
        $isInRenderer = isset($METADATA_RENDERERS[$id]);
        $orig = $isInRenderer ? $METADATA_RENDERERS[$id] : $this->read($id);
        $meta = $orig;
        if ($render && !$isInRenderer) {
            $meta = p_render_metadata($id, $orig) ?? $orig;
        }

        foreach ($persistent ? ['current', 'persistent'] : ['current'] as $section) {
            $meta[$section] = $this->merge($meta[$section] ?? [], $data);
        }

        // the renderer has references to both keys, then $orig is changed as well
        if ($meta == $orig) {
            return true;
        }
        if ($isInRenderer) {
            $METADATA_RENDERERS[$id]['current'] = $meta['current'];
            $METADATA_RENDERERS[$id]['persistent'] = $meta['persistent'];
            return true;
        }
        return p_save_metadata($id, $meta);
    }

    /**
     * Empty all values that are not persistent, used when a page is deleted
     */
    public function purge(string $id): bool
    {
        $meta = p_read_metadata($id);
        $meta['current'] = array_fill_keys(array_keys($meta['current'] ?? []), '');
        return p_save_metadata($id, $meta);
    }

    /**
     * The metadata of the current page is requested several times, only this one is kept in memory
     *
     * @return array<mixed>
     */
    private function read(string $id): array
    {
        global $ID;
        return p_read_metadata($id, $ID == $id);
    }

    /**
     * Render the metadata again if it is outdated
     *
     * @param array<mixed> $meta
     * @return array<mixed>
     */
    private function update(string $id, array $meta, int $render): array
    {
        if (isset($this->rendered[$id]) || !page_exists($id)) {
            return $meta;
        }

        $cache = new CacheRenderer($id, wikiFN($id), 'metadata');
        $isAllowed = ($render & METADATA_RENDER_UNLIMITED) || count($this->rendered) < $this->renderLimit;
        if (!$isAllowed || !$this->isOutdated($id, $cache, $render)) {
            return $meta;
        }
        if ($this->rememberRendered) {
            $this->rendered[$id] = true;
        }

        $rendered = p_render_metadata($id, $meta) ?? $meta;
        // the time is stored even if nothing changed, so that the cache file is touched
        if ($rendered == $meta || p_save_metadata($id, $rendered)) {
            $cache->storeCache((string)time());
        } else {
            msg('Unable to save metadata file. Hint: disk full; file permissions; safe_mode setting.', -1);
        }
        return $rendered;
    }

    private function isOutdated(string $id, CacheRenderer $cache, int $render): bool
    {
        if (!($render & METADATA_RENDER_USING_SIMPLE_CACHE)) {
            return !$cache->useCache();
        }
        return !file_exists(metaFN($id, '.meta'))
            || !file_exists($cache->cache)
            || filemtime(wikiFN($id)) > filemtime($cache->cache);
    }

    /**
     * @param array<mixed> $current
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private function merge(array $current, array $data): array
    {
        foreach ($data as $key => $value) {
            $isProtected = in_array($key, self::PROTECTED_KEYS, true);
            if ($key !== 'relation' && !$isProtected) {
                $current[$key] = $value;
            } elseif (is_array($value) && $isProtected) {
                $current[$key] = empty($current[$key]) ? $value : array_replace((array)$current[$key], $value);
            } elseif (is_array($value) && $value !== []) {
                $current[$key] = $this->mergeRelation(
                    is_array($current[$key] ?? null) ? $current[$key] : [],
                    $value
                );
            }
        }
        return $current;
    }

    /**
     * @param array<mixed> $current
     * @param array<mixed> $relation
     * @return array<mixed>
     */
    private function mergeRelation(array $current, array $relation): array
    {
        foreach ($relation as $key => $value) {
            $current[$key] = is_array($current[$key] ?? null)
                ? array_replace($current[$key], (array)$value)
                : $value;
        }
        return $current;
    }
}
