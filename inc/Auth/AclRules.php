<?php

namespace dokuwiki\Auth;

use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Utf8\PhpString;

/**
 * Finds the permission that the ACL rules give to a user
 */
class AclRules
{
    /**
     * @param AuthPlugin $auth
     * @param string[] $rules the rules as read by AclFile
     */
    public function __construct(
        private readonly AuthPlugin $auth,
        private readonly array $rules
    ) {
    }

    /**
     * Get the permission of a page
     *
     * The rules of the page come first, then the ones of its namespaces up to the root. The first
     * level with a rule for the user or their groups decides, the highest permission there counts.
     * Superusers are not checked here.
     *
     * @param string $id page ID (needs to be resolved and cleaned)
     * @param string $user empty for an anonymous user
     * @param array<string|int> $groups
     * @return int one of the AUTH_* constants
     */
    public function getPermission(string $id, string $user, array $groups): int
    {
        $names = $this->getEncodedNames($user, $groups);

        foreach ($this->getPaths($id) as $path) {
            $permission = $this->getHighestPermission($path, $names);
            if ($permission !== null) {
                return $permission;
            }
        }

        msg('No ACL setup yet! Denying access to everyone.');
        return AUTH_NONE;
    }

    /**
     * Get the names as they are written in the rules
     *
     * @param string $user
     * @param array<string|int> $groups
     * @return string[]
     */
    private function getEncodedNames(string $user, array $groups): array
    {
        $names = ['@ALL'];
        foreach ($groups as $group) {
            $names[] = '@' . NameEncoder::encode((string)$this->auth->cleanGroup($this->foldCase((string)$group)));
        }

        $user = NameEncoder::encode((string)$this->auth->cleanUser($this->foldCase($user)));
        if ($user !== '') {
            $names[] = $user;
        }
        return $names;
    }

    private function foldCase(string $name): string
    {
        return $this->auth->isCaseSensitive() ? $name : PhpString::strtolower($name);
    }

    /**
     * @return string[] the page and its namespaces, the closest one first
     */
    private function getPaths(string $id): array
    {
        $paths = [$id];
        $namespace = (string)getNS($id);
        while ($namespace !== '') {
            $paths[] = $namespace . ':*';
            $namespace = (string)getNS($namespace);
        }
        $paths[] = '*';
        return $paths;
    }

    /**
     * @param string $path
     * @param string[] $names
     * @return int|null null when no rule matches
     */
    private function getHighestPermission(string $path, array $names): ?int
    {
        $highest = -1;
        $matches = preg_grep('/^' . preg_quote($path, '/') . '[ \t]+([^ \t]+)[ \t]+/', $this->rules) ?: [];
        foreach ($matches as $rule) {
            $parts = preg_split('/[ \t]+/', (string)preg_replace('/#.*$/', '', $rule)) ?: [];
            $name = $parts[1] ?? '';
            if ($name !== '@ALL') {
                $name = $this->foldCase($name);
            }
            if (!in_array($name, $names, true)) {
                continue;
            }

            $permission = $parts[2] ?? '';
            if ($permission === '') {
                continue;
            }

            // rules cannot make somebody an admin, a word instead of a number allows nothing
            $highest = max($highest, min((int)$permission, AUTH_DELETE));
        }
        return $highest === -1 ? null : $highest;
    }
}
