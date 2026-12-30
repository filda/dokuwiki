<?php

namespace dokuwiki\Metadata;

/**
 * Reads and writes the metadata files
 */
class MetadataStore
{
    /**
     * read the metadata from source/cache for $id
     * (internal use only - called by p_get_metadata & p_set_metadata)
     *
     * @param string $id absolute wiki page id
     * @param bool $cache whether or not to cache metadata in memory
     *                             (only use for metadata likely to be accessed several times)
     *
     * @return   array             metadata
     * @author   Christopher Smith <chris@jalakai.co.uk>
     *
     */
    public static function read($id, $cache = false)
    {
        global $cache_metadata;

        if (isset($cache_metadata[(string)$id])) return $cache_metadata[(string)$id];

        $file = metaFN($id, '.meta');
        $meta = file_exists($file) ?
            unserialize(io_readFile($file, false), ['allowed_classes' => false]) :
            ['current' => [], 'persistent' => []];

        if ($cache) {
            $cache_metadata[(string)$id] = $meta;
        }

        return $meta;
    }

    /**
     * This is the backend function to save a metadata array to a file
     *
     * @param string $id absolute wiki page id
     * @param array $meta metadata
     *
     * @return   bool              success / fail
     */
    public static function save($id, $meta)
    {
        // sync cached copies, including $INFO metadata
        global $cache_metadata, $INFO;

        if (isset($cache_metadata[$id])) $cache_metadata[$id] = $meta;
        if (!empty($INFO) && isset($INFO['id']) && ($id == $INFO['id'])) {
            $INFO['meta'] = $meta['current'];
        }

        return io_saveFile(metaFN($id, '.meta'), serialize($meta));
    }
}
