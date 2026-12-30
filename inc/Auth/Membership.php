<?php

namespace dokuwiki\Auth;

use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Utf8\PhpString;

/**
 * Matches users against a list of users and groups like the settings superuser and manager
 */
class Membership
{
    public function __construct(private readonly AuthPlugin $auth)
    {
    }

    /**
     * Check if the user or one of their groups is in the list
     *
     * The names must not be encoded.
     *
     * @param string $list comma separated users and groups, @ALL for everybody
     * @param string $user
     * @param array<string|int> $groups numeric names may be integers when they were array keys
     * @return bool
     */
    public function isMember(string $list, string $user, array $groups): bool
    {
        $user = (string)$this->auth->cleanUser($this->foldCase($user));
        $groups = array_map(
            fn(string|int $group): string => (string)$this->auth->cleanGroup($this->foldCase((string)$group)),
            $groups
        );

        foreach (array_filter(array_map(trim(...), explode(',', $list))) as $member) {
            if ($member === '@ALL') {
                return true;
            }
            $member = $this->foldCase($member);
            $found = $member[0] === '@'
                ? in_array((string)$this->auth->cleanGroup(substr($member, 1)), $groups, true)
                : (string)$this->auth->cleanUser($member) === $user;
            if ($found) {
                return true;
            }
        }

        return false;
    }

    private function foldCase(string $name): string
    {
        return $this->auth->isCaseSensitive() ? $name : PhpString::strtolower($name);
    }
}
