<?php

namespace dokuwiki\File;

use Closure;
use dokuwiki\Utf8\PhpString;
use JpegMeta;

/**
 * Callbacks for the DirectoryWalker, they collect media files
 *
 * Both methods know these options:
 *   $opts['depth']     recursion level, 0 for all
 *   $opts['showmsg']   shows message if invalid media id is used
 *   $opts['skipacl']   skip acl checking
 *   $opts['pattern']   check given pattern
 */
class MediaCollector
{
    /**
     * @param Closure(string): int $permission returns the permission of the current user for an ID
     */
    public function __construct(protected readonly Closure $permission)
    {
    }

    public static function fromConfig(): self
    {
        return new self(auth_quickaclcheck(...));
    }

    /**
     * List all mediafiles in a namespace
     *   $opts['hash']      add hashes to result list
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param mixed[] $data the results
     * @param array<string, scalar|null> $opts
     * @return bool if this directory should be traversed, always false for files
     */
    public function media(&$data, string $base, string $file, string $type, int $lvl, array $opts): bool
    {
        if ($type === 'd') {
            return $this->isTraversed($file, $opts);
        }
        $info = $this->accept($file, $opts);
        if ($info === null) {
            return false;
        }

        $path = $base . '/' . $file;
        $info['file'] = PhpString::basename($file);
        $info['size'] = filesize($path);
        $info['mtime'] = filemtime($path);
        $info['writable'] = is_writable($path);
        $info['isimg'] = (bool)preg_match("/\.(jpe?g|gif|png)$/", $file);
        if ($info['isimg']) {
            $info['meta'] = new JpegMeta($path);
        }
        if (!empty($opts['hash'])) {
            $content = (string)io_readFile(mediaFN($info['id']), false);
            $info['hash'] = md5($content); // NOSONAR the remote API promises an MD5 hash
        }

        $data[] = $info;
        return false;
    }

    /**
     * List all mediafiles in a namespace as MediaFile objects
     *
     * @param mixed[] $data the results
     * @param array<string, scalar|null> $opts
     * @return bool if this directory should be traversed, always false for files
     */
    public function mediaFiles(&$data, string $base, string $file, string $type, int $lvl, array $opts): bool
    {
        if ($type === 'd') {
            return $this->isTraversed($file, $opts);
        }
        $info = $this->accept($file, $opts);
        if ($info !== null) {
            $data[] = new MediaFile($info['id']);
        }
        return false;
    }

    /**
     * @param array<string, scalar|null> $opts
     */
    protected function isTraversed(string $dir, array $opts): bool
    {
        return empty($opts['depth']) || substr_count($dir, '/') < $opts['depth'];
    }

    /**
     * @param array<string, scalar|null> $opts
     * @return array{id: string, perm: int}|null null when the file is not listed
     */
    protected function accept(string $file, array $opts): ?array
    {
        $id = PathId::fromPath($file, true);
        if ($id !== cleanID($id)) {
            if (!empty($opts['showmsg'])) {
                msg(hsc($id) . ' is not a valid file name for DokuWiki - skipped', -1);
            }
            return null;
        }

        //check ACL for namespace (we have no ACL for mediafiles)
        $permission = ($this->permission)(mediaAclPath($id));
        if (empty($opts['skipacl']) && $permission < AUTH_READ) {
            return null;
        }
        if (!empty($opts['pattern']) && !@preg_match((string)$opts['pattern'], $id)) {
            return null;
        }
        return ['id' => $id, 'perm' => $permission];
    }
}
