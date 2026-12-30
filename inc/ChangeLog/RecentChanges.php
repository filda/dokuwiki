<?php

namespace dokuwiki\ChangeLog;

use Closure;
use Generator;

/**
 * Lists the recent changes of the whole wiki
 *
 * The RECENTS_* flags control which changes are included, see getRecents().
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Ben Coburn <btcoburn@silicodon.net>
 * @author Kate Arzamastseva <pshns@ukr.net>
 * @author Michael Hamann <michael@content-space.de>
 *
 * @phpstan-type Change array<string, mixed>
 */
class RecentChanges
{
    /**
     * @param string               $pageLog       File name of the changelog of all pages
     * @param string               $mediaLog      File name of the changelog of all media files
     * @param Closure(string): int $getPermission Returns the permission of the current user for an ID
     */
    public function __construct(
        private readonly string $pageLog,
        private readonly string $mediaLog,
        private readonly Closure $getPermission
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self($conf['changelog'], $conf['media_changelog'], auth_quickaclcheck(...));
    }

    /**
     * Get a number of changes, the newest first
     *
     * @param int    $first Number of changes to skip
     * @param int    $num   Number of changes to return
     * @param string $ns    Restrict to the given namespace
     * @param int    $flags RECENTS_* flags
     * @return list<Change>
     */
    public function getLatest(int $first, int $num, string $ns = '', int $flags = 0): array
    {
        $recent = [];
        if ($num === 0) {
            return $recent;
        }

        foreach ($this->readWithMode($ns, $flags) as $change) {
            if (--$first >= 0) {
                continue;
            }
            $recent[] = $change;
            if (count($recent) >= $num) {
                break;
            }
        }
        return $recent;
    }

    /**
     * Get the changes of a period, the oldest first
     *
     * @param int      $from  Date of the oldest change to return
     * @param int|null $to    Date of the newest change to return
     * @param string   $ns    Restrict to the given namespace
     * @param int      $flags RECENTS_* flags, RECENTS_MEDIA_PAGES_MIXED is not supported
     * @return list<Change>
     */
    public function getSince(int $from, ?int $to = null, string $ns = '', int $flags = 0): array
    {
        $recent = [];
        if ($to && $to < $from) {
            return $recent;
        }

        $seen = [];
        foreach ($this->read($ns, $flags, $seen) as $change) {
            if ($change['date'] < $from) {
                break;
            }
            if (!$to || $change['date'] <= $to) {
                $recent[] = $change;
            }
        }
        return array_reverse($recent);
    }

    /**
     * Parse a line and check whether it should be included
     *
     * @param string                $line  Changelog line
     * @param string                $ns    Restrict to the given namespace
     * @param int                   $flags RECENTS_* flags
     * @param array<array-key, int> $seen  IDs that were already handled, they are skipped
     * @return Change|false
     */
    public function parseLine(string $line, string $ns, int $flags, array &$seen): array|false
    {
        $change = ChangeLog::parseLogLine($line);
        if (!is_array($change) || isset($seen[$change['id']]) || !$this->hasWantedType($change['type'], $flags)) {
            return false;
        }
        $seen[$change['id']] = 1;

        if (isHiddenPage($change['id']) || !$this->isInNamespace($change['id'], $ns, $flags)) {
            return false;
        }

        $isMedia = (bool)($flags & RECENTS_MEDIA_CHANGES);
        $change['perms'] = ($this->getPermission)($isMedia ? mediaAclPath($change['id']) : $change['id']);
        if ($change['perms'] < AUTH_READ) {
            return false;
        }

        if ($flags & RECENTS_SKIP_DELETED) {
            $file = $isMedia ? mediaFN($change['id']) : wikiFN($change['id']);
            return file_exists($file) ? $change : false;
        }
        return $change;
    }

    private function hasWantedType(string $type, int $flags): bool
    {
        if ($type !== DOKU_CHANGE_TYPE_CREATE && ($flags & RECENTS_ONLY_CREATION)) {
            return false;
        }
        return $type !== DOKU_CHANGE_TYPE_MINOR_EDIT || !($flags & RECENTS_SKIP_MINORS);
    }

    private function isInNamespace(string $id, string $ns, int $flags): bool
    {
        if ($ns !== '' && !str_starts_with($id, $ns . ':')) {
            return false;
        }
        return !($flags & RECENTS_SKIP_SUBSPACES) || (string)getNS($id) === $ns;
    }

    /**
     * Read the changes of pages, media files or both
     *
     * @return Generator<int, Change>
     */
    private function readWithMode(string $ns, int $flags): Generator
    {
        $seen = [];
        $isMedia = (bool)($flags & RECENTS_MEDIA_CHANGES);
        $changes = $this->addMode(
            $this->read($ns, $flags, $seen),
            $isMedia ? RevisionInfo::MODE_MEDIA : RevisionInfo::MODE_PAGE
        );
        if (!($flags & RECENTS_MEDIA_PAGES_MIXED)) {
            return $changes;
        }

        return $this->merge(
            $changes,
            $this->addMode($this->read($ns, $flags | RECENTS_MEDIA_CHANGES, $seen), RevisionInfo::MODE_MEDIA)
        );
    }

    /**
     * Read the changes of one changelog, the newest first
     *
     * @param array<array-key, int> $seen IDs that were already handled
     * @return Generator<int, Change>
     */
    private function read(string $ns, int $flags, array &$seen): Generator
    {
        $file = ($flags & RECENTS_MEDIA_CHANGES) ? $this->mediaLog : $this->pageLog;
        $lines = is_readable($file) ? file($file) : false;

        foreach (array_reverse($lines ?: []) as $line) {
            $change = $this->parseLine($line, $ns, $flags, $seen);
            if ($change !== false) {
                yield $change;
            }
        }
    }

    /**
     * @param Generator<int, Change> $changes
     * @return Generator<int, Change>
     */
    private function addMode(Generator $changes, string $mode): Generator
    {
        foreach ($changes as $change) {
            $change['mode'] = $mode;
            yield $change;
        }
    }

    /**
     * Merge two lists of changes by date, the second one goes first when the dates are the same
     *
     * @param Generator<int, Change> $first
     * @param Generator<int, Change> $second
     * @return Generator<int, Change>
     */
    private function merge(Generator $first, Generator $second): Generator
    {
        while ($first->valid() || $second->valid()) {
            $useSecond = $second->valid()
                && (!$first->valid() || $second->current()['date'] >= $first->current()['date']);
            $newest = $useSecond ? $second : $first;
            yield $newest->current();
            $newest->next();
        }
    }
}
