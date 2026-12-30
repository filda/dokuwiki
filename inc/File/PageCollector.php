<?php

namespace dokuwiki\File;

use Closure;
use dokuwiki\Utf8\PhpString;

/**
 * Callbacks for the DirectoryWalker, they collect pages, files and namespaces
 *
 * All methods check the ACL for document READ rights. Namespaces (directories) are not checked (when sneaky_index is
 * 0) as this would break the recursion: a nonreadable directory can contain a readable one.
 */
class PageCollector
{
    /**
     * @param Closure(string): int $permission returns the permission of the current user for an ID
     * @param bool $sneakyIndex the option sneaky_index, hides the namespaces the user may not read
     */
    public function __construct(protected readonly Closure $permission, protected readonly bool $sneakyIndex = false)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self(auth_quickaclcheck(...), (bool)$conf['sneaky_index']);
    }

    /**
     * Searches for pages beginning with the given query
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param mixed[] $data the results
     * @param array<string, scalar|null> $opts
     */
    public function startsWith(&$data, string $base, string $file, string $type, int $lvl, array $opts): bool
    {
        return $this->universal($data, $base, $file, $type, $lvl, [
            'idmatch' => '(^|:)' . preg_quote((string)$opts['query'], '/') . '/',
            'listfiles' => true,
            'pagesonly' => true,
        ]);
    }

    /**
     * Build the browsable index of pages
     *
     * $opts['ns'] is the currently viewed namespace
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param mixed[] $data the results
     * @param array<string, scalar|null> $opts
     */
    public function index(&$data, string $base, string $file, string $type, int $lvl, array $opts): bool
    {
        $isCurrent = preg_match('#^' . preg_quote($file, '#') . '(/|$)#', '/' . ($opts['ns'] ?? ''));

        return $this->universal($data, $base, $file, $type, $lvl, [
            'pagesonly' => true,
            'listdirs' => true,
            'listfiles' => empty($opts['nofiles']),
            'sneakyacl' => $this->sneakyIndex,
            // Hacky, should rather use recmatch
            'depth' => $isCurrent ? 0 : -1,
        ]);
    }

    /**
     * List all namespaces
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param mixed[] $data the results
     */
    public function namespaces(&$data, string $base, string $file, string $type, int $lvl): bool
    {
        return $this->universal($data, $base, $file, $type, $lvl, ['listdirs' => true]);
    }

    /**
     * This function just lists documents (for RSS namespace export)
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param mixed[] $data the results
     */
    public function listNamespace(&$data, string $base, string $file, string $type): bool
    {
        if ($type !== 'd' && $this->isPage($file)) {
            $this->addReadable($data, PathId::fromPath($file));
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
     * @param mixed[] $data the results
     * @param array<string, scalar|null> $opts
     */
    public function nameContains(&$data, string $base, string $file, string $type, int $lvl, array $opts): bool
    {
        if (
            $type === 'd' || !$this->isPage($file)
            || empty($opts['query']) || !str_contains($file, (string)$opts['query'])
        ) {
            return true;
        }
        return $this->addReadable($data, PathId::fromPath($file));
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
     * @param mixed[] $data the results
     * @param array<string, scalar|null> $opts
     */
    public function allPages(&$data, string $base, string $file, string $type, int $lvl, array $opts): bool
    {
        $maxDepth = $opts['depth'] ?? 0;
        if ($maxDepth > 0) {
            $depth = count(explode('/', ltrim($file, '/')));
            if ($depth > $maxDepth || ($type === 'd' && $depth == $maxDepth)) {
                return false;
            }
        }
        if ($type === 'd' || !$this->isPage($file)) {
            return true;
        }

        $id = PathId::fromPath($file);
        if (empty($opts['skipacl']) && !$this->isReadable($id)) {
            return false;
        }

        $time = filemtime($base . '/' . $file);
        $item = ['id' => $id, 'rev' => $time, 'mtime' => $time, 'size' => filesize($base . '/' . $file)];
        if (!empty($opts['hash'])) {
            $item['hash'] = md5(trim(rawWiki($id))); // NOSONAR the remote API promises an MD5 hash
        }

        $data[] = $item;
        return true;
    }

    /**
     * This is a very universal callback, replacing many of the former individual functions at the cost of a more
     * complex setup. The options are described at search_universal().
     *
     * @author Andreas Gohr <gohr@cosmocode.de>
     *
     * @param mixed[] $data the results
     * @param array<string, scalar|null> $opts
     * @return bool if this directory should be traversed (true) or not (false), ignored for files
     */
    public function universal(&$data, string $base, string $file, string $type, int $lvl, array $opts): bool
    {
        $isDir = $type === 'd';
        $id = PathId::fromPath($file, $isDir || !empty($opts['keeptxt']));
        if ($id !== cleanID($id)) {
            if (!empty($opts['showmsg'])) {
                msg(hsc($id) . ' is not a valid file name for DokuWiki - skipped', -1);
            }
            return false;
        }

        $isTraversed = !$isDir || empty($opts['depth']) || substr_count($file, '/') < $opts['depth'];
        if ($isDir && $isTraversed && !$this->matches($opts, 'recmatch', $file)) {
            return false;
        }

        $item = [
            'id' => $id,
            'ns' => getNS($id),
            'perm' => empty($opts['skipacl']) ? ($this->permission)($isDir ? $id . ':*' : $id) : AUTH_DELETE,
        ];
        if ($isDir && !empty($opts['listdirs']) && !empty($opts['sneakyacl']) && $item['perm'] < AUTH_READ) {
            return false; //neither list nor recurse forbidden items
        }
        if (!($isDir ? $this->isDirListed($item, $file, $opts) : $this->isFileListed($item, $file, $opts))) {
            return $isTraversed;
        }

        $item['type'] = $type;
        $item['level'] = $lvl;
        $item['open'] = $isTraversed;
        $data[] = $item + $this->readDetails($id, $base . '/' . $file, $type, $opts);
        return $isTraversed;
    }

    /**
     * @param array{id: string, ns: string|false, perm: int} $item
     * @param array<string, scalar|null> $opts
     */
    protected function isDirListed(array $item, string $file, array $opts): bool
    {
        return !empty($opts['listdirs'])
            && $this->matches($opts, 'dirmatch', $file)
            && $this->matches($opts, 'nsmatch', (string)$item['ns']);
    }

    /**
     * @param array{id: string, ns: string|false, perm: int} $item
     * @param array<string, scalar|null> $opts
     */
    protected function isFileListed(array $item, string $file, array $opts): bool
    {
        return !empty($opts['listfiles'])
            && $item['perm'] >= AUTH_READ
            && (empty($opts['pagesonly']) || $this->isPage($file))
            && (!empty($opts['showhidden']) || !isHiddenPage($item['id']))
            && $this->matches($opts, 'filematch', $file)
            && $this->matches($opts, 'idmatch', $item['id']);
    }

    /**
     * @param array<string, scalar|null> $opts
     * @return mixed[] the values the options ask for
     */
    protected function readDetails(string $id, string $path, string $type, array $opts): array
    {
        $details = [];
        if (!empty($opts['meta'])) {
            $time = filemtime($path);
            $details = [
                'file' => PhpString::basename($path),
                'size' => filesize($path),
                'mtime' => $time,
                'rev' => $time,
                'writable' => is_writable($path),
                'executable' => is_executable($path),
            ];
        }
        if ($type === 'f' && !empty($opts['hash'])) {
            $details['hash'] = md5((string)io_readFile($path, false)); // NOSONAR plugins expect an MD5 hash
        }
        if ($type === 'f' && !empty($opts['firsthead'])) {
            $details['title'] = p_get_first_heading($id, METADATA_DONT_RENDER);
        }
        return $details;
    }

    /**
     * @param array<string, scalar|null> $opts
     */
    protected function matches(array $opts, string $option, string $subject): bool
    {
        return empty($opts[$option]) || preg_match('/' . $opts[$option] . '/', $subject);
    }

    protected function isPage(string $file): bool
    {
        return str_ends_with($file, '.txt');
    }

    protected function isReadable(string $id): bool
    {
        return ($this->permission)($id) >= AUTH_READ;
    }

    /**
     * @param mixed[] $data
     */
    protected function addReadable(&$data, string $id): bool
    {
        if (!$this->isReadable($id)) {
            return false;
        }
        $data[] = ['id' => $id];
        return true;
    }
}
