<?php

namespace dokuwiki\Io;

use dokuwiki\Extension\Event;
use RuntimeException;

/**
 * Directories of the namespaces
 */
class Namespaces
{
    protected const MAX_DEPTH = 128;

    public function __construct(protected readonly Directories $directories)
    {
    }

    public static function fromConfig(): self
    {
        return new self(Directories::fromConfig());
    }

    /**
     * Removes empty directories
     *
     * Sends IO_NAMESPACE_DELETED events for 'pages' and 'media' namespaces.
     * Event data:
     * $data[0]    ns: The colon separated namespace path minus the trailing page name.
     * $data[1]    ns_type: 'pages' or 'media' namespace tree.
     *
     * @param string $id a pageid, the namespace of that id will be tried to deleted
     * @param string $directory the directory of the root namespace
     * @param string|null $type 'pages' or 'media', null for other trees: these send no events and return false
     * @return bool true if at least one namespace was deleted
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public function sweep(string $id, string $directory, ?string $type): bool
    {
        $deleted = false;
        while (($id = getNS($id)) !== false) {
            if (!@rmdir($directory . '/' . utf8_encodeFN(str_replace(':', '/', $id)))) {
                break;
            }
            if ($type !== null) {
                $deleted = true;
                $data = [$id, $type];
                Event::createAndTrigger('IO_NAMESPACE_DELETED', $data);
            }
        }
        return $deleted;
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
     * @param string $type 'pages' or 'media'
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public function create(string $id, string $type = 'pages'): void
    {
        $path = match ($type) {
            'pages' => wikiFN(...),
            'media' => mediaFN(...),
            default => throw new RuntimeException('Bad $ns_type parameter for io_createNamespace().'),
        };
        // refuse to create excessively deep hierarchies #4613
        if (substr_count($id, ':') >= self::MAX_DEPTH) {
            throw new RuntimeException(
                'Refusing to create nested namespace hierarchy deeper than ' . self::MAX_DEPTH . ' levels'
            );
        }

        $file = $path($id);
        $missing = $this->findMissing($id, $path);
        $this->directories->createFor($file);
        foreach ($missing as $namespace) {
            $data = [$namespace, $type];
            Event::createAndTrigger('IO_NAMESPACE_CREATED', $data);
        }
    }

    /**
     * @param callable(string): string $path gives the file for an ID
     * @return string[] the namespaces of the ID without a directory, parents first
     */
    protected function findMissing(string $id, callable $path): array
    {
        $missing = [];
        $parts = explode(':', $id);
        $directory = dirname($path($id));
        while (!file_exists($directory)) {
            array_pop($parts);
            $namespace = implode(':', $parts);
            if ($namespace === '') {
                break;
            }
            array_unshift($missing, $namespace);
            $directory = dirname($path($namespace));
        }
        return $missing;
    }
}
