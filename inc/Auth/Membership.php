<?php

namespace dokuwiki\Auth;

use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Input\Input;
use dokuwiki\Utf8\PhpString;

/**
 * Tells whether a user is in a list of users and groups like superuser and manager
 */
class Membership
{
    /**
     * Check if a user is a manager
     *
     * Should usually be called without any parameters to check the current
     * user.
     *
     * The info is available through $INFO['ismanager'], too
     *
     * @param string $user Username
     * @param array $groups List of groups the user is in
     * @param bool $adminonly when true checks if user is admin
     * @param bool $recache set to true to refresh the cache
     * @return bool
     * @see    auth_isadmin
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function isManager($user = null, $groups = null, $adminonly = false, $recache = false)
    {
        global $conf;
        global $USERINFO;
        /* @var AuthPlugin $auth */
        global $auth;
        /* @var Input $INPUT */
        global $INPUT;


        if (!$auth instanceof AuthPlugin) return false;
        if (is_null($user)) {
            if (!$INPUT->server->has('REMOTE_USER')) {
                return false;
            }
            $user = $INPUT->server->str('REMOTE_USER');
        }
        if (is_null($groups)) {
            // checking the logged in user, or another one?
            if ($USERINFO && $user === $INPUT->server->str('REMOTE_USER')) {
                $groups =  (array) $USERINFO['grps'];
            } else {
                $groups = User::load($user)?->getGroups() ?? [];
            }
        }

        // prefer cached result
        static $cache = [];
        $cachekey = serialize([$user, $adminonly, $groups]);
        if (!isset($cache[$cachekey]) || $recache) {
            // check superuser match
            $ok = self::isMember($conf['superuser'], $user, $groups);

            // check managers
            if (!$ok && !$adminonly) {
                $ok = self::isMember($conf['manager'], $user, $groups);
            }

            $cache[$cachekey] = $ok;
        }

        return $cache[$cachekey];
    }

    /**
     * Match a user and his groups against a comma separated list of
     * users and groups to determine membership status
     *
     * Note: all input should NOT be nameencoded.
     *
     * @param string $memberlist commaseparated list of allowed users and groups
     * @param string $user       user to match against
     * @param array  $groups     groups the user is member of
     * @return bool       true for membership acknowledged
     */
    public static function isMember($memberlist, $user, array $groups)
    {
        /* @var AuthPlugin $auth */
        global $auth;
        if (!$auth instanceof AuthPlugin) return false;

        // numeric names may arrive as integers when they were used as array keys
        // (PHP coerces numeric keys); cast to string so the strict comparisons
        // below match again without weakening them
        $user   = (string) $user;
        $groups = array_map(strval(...), $groups);

        // clean user and groups
        if (!$auth->isCaseSensitive()) {
            $user   = PhpString::strtolower($user);
            $groups = array_map(PhpString::strtolower(...), $groups);
        }
        $user   = $auth->cleanUser($user);
        $groups = array_map($auth->cleanGroup(...), $groups);

        // extract the memberlist
        $members = explode(',', $memberlist);
        $members = array_map(trim(...), $members);
        $members = array_unique($members);
        $members = array_filter($members);

        // compare cleaned values
        foreach ($members as $member) {
            if ($member == '@ALL') return true;
            if (!$auth->isCaseSensitive()) $member = PhpString::strtolower($member);
            if ($member[0] == '@') {
                $member = $auth->cleanGroup(substr($member, 1));
                if (in_array($member, $groups, true)) return true;
            } else {
                $member = $auth->cleanUser($member);
                if ($member === $user) return true;
            }
        }

        // still here? not a member!
        return false;
    }
}
