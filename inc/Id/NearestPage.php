<?php

namespace dokuwiki\Id;

use Closure;
use dokuwiki\File\Existence;

/**
 * Finds a page in the current or a higher namespace
 */
class NearestPage
{
    /**
     * @param string $currentId the ID of the current page
     * @param (Closure(string): int)|null $permission returns the permission of the current user for an ID, null
     *                                                ignores the ACLs
     */
    public function __construct(protected readonly string $currentId, protected readonly ?Closure $permission = null)
    {
    }

    /**
     * Find a page in the current namespace or any higher namespace that can be accessed by the current user
     *
     * Used for sidebars, but can be used other stuff as well
     *
     * @param string $page the pagename you're looking for
     * @return false|string the full page id of the found page, false if any
     */
    public function find(string $page): string|false
    {
        if ($page === '') {
            return false;
        }

        $namespace = $this->currentId;
        do {
            $namespace = IdParts::getNamespace((string)$namespace);
            $id = cleanID("$namespace:$page");
            if (Existence::page($id) && $this->isReadable($id)) {
                return $id;
            }
        } while ($namespace !== false);

        return false;
    }

    protected function isReadable(string $id): bool
    {
        return !$this->permission instanceof Closure || ($this->permission)($id) >= AUTH_READ;
    }
}
