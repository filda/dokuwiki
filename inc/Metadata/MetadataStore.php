<?php

namespace dokuwiki\Metadata;

/**
 * Reads and writes the metadata files
 *
 * @author Christopher Smith <chris@jalakai.co.uk>
 */
class MetadataStore
{
    /**
     * @param string $id Absolute wiki page ID
     * @return array<mixed> Empty metadata when the file is missing or damaged
     */
    public function read(string $id): array
    {
        $file = metaFN($id, '.meta');
        $meta = file_exists($file)
            ? unserialize((string)io_readFile($file, false), ['allowed_classes' => false])
            : null;

        return is_array($meta) ? $meta : ['current' => [], 'persistent' => []];
    }

    /**
     * @param string               $id   Absolute wiki page ID
     * @param array<mixed> $meta
     */
    public function save(string $id, array $meta): bool
    {
        return io_saveFile(metaFN($id, '.meta'), serialize($meta));
    }
}
