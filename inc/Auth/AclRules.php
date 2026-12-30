<?php

namespace dokuwiki\Auth;

use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Input\Input;
use dokuwiki\Utf8\PhpString;

/**
 * The rules of the ACL file and the permission they give
 */
class AclRules
{
    /**
     * Loads the ACL setup and handle user wildcards
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @return array
     */
    public static function load()
    {
        global $config_cascade;
        global $USERINFO;
        /* @var Input $INPUT */
        global $INPUT;

        if (!is_readable($config_cascade['acl']['default'])) return [];

        $acl = file($config_cascade['acl']['default']);

        $out = [];
        foreach ($acl as $line) {
            $line = trim($line);
            if (empty($line) || ($line[0] == '#')) continue; // skip blank lines & comments
            [$id, $rest] = preg_split('/[ \t]+/', $line, 2);

            // substitute user wildcard first (its 1:1)
            if (strstr($line, '%USER%')) {
                // if user is not logged in, this ACL line is meaningless - skip it
                if (!$INPUT->server->has('REMOTE_USER')) continue;

                $id   = str_replace('%USER%', cleanID($INPUT->server->str('REMOTE_USER')), $id);
                $rest = str_replace('%USER%', NameEncoder::encode($INPUT->server->str('REMOTE_USER')), $rest);
            }

            // substitute group wildcard (its 1:m)
            if (strstr($line, '%GROUP%')) {
                // if user is not logged in, grps is empty, no output will be added (i.e. skipped)
                if (isset($USERINFO['grps'])) {
                    foreach ((array) $USERINFO['grps'] as $grp) {
                        $nid   = str_replace('%GROUP%', cleanID($grp), $id);
                        $nrest = str_replace('%GROUP%', '@' . NameEncoder::encode($grp), $rest);
                        $out[] = "$nid\t$nrest";
                    }
                }
            } else {
                $out[] = "$id\t$rest";
            }
        }

        return $out;
    }

    /**
     * default ACL check method
     *
     * DO NOT CALL DIRECTLY, use auth_aclcheck() instead
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param  array $data event data
     * @return int   permission level
     */
    public static function getPermission($data)
    {
        $id     =& $data['id'];
        $user   =& $data['user'];
        $groups =& $data['groups'];

        global $conf;
        global $AUTH_ACL;
        /* @var AuthPlugin $auth */
        global $auth;

        // if no ACL is used always return upload rights
        if (!$conf['useacl']) return AUTH_UPLOAD;
        if (!$auth instanceof AuthPlugin) return AUTH_NONE;
        if (!is_array($AUTH_ACL)) return AUTH_NONE;

        //make sure groups is an array
        if (!is_array($groups)) $groups = [];

        //if user is superuser or in superusergroup return 255 (acl_admin)
        if (auth_isadmin($user, $groups)) {
            return AUTH_ADMIN;
        }

        if (!$auth->isCaseSensitive()) {
            $user   = PhpString::strtolower($user);
            $groups = array_map(PhpString::strtolower(...), $groups);
        }
        $user   = NameEncoder::encode($auth->cleanUser($user));
        $groups = array_map($auth->cleanGroup(...), $groups);

        //prepend groups with @ and nameencode
        foreach ($groups as &$group) {
            $group = '@' . NameEncoder::encode($group);
        }

        $ns   = getNS($id);
        $perm = -1;

        //add ALL group
        $groups[] = '@ALL';

        //add User
        if ($user) $groups[] = $user;

        //check exact match first
        $matches = preg_grep('/^' . preg_quote($id, '/') . '[ \t]+([^ \t]+)[ \t]+/', $AUTH_ACL);
        if (count($matches)) {
            foreach ($matches as $match) {
                $match = preg_replace('/#.*$/', '', $match); //ignore comments
                $acl   = preg_split('/[ \t]+/', $match);
                if (!$auth->isCaseSensitive() && $acl[1] !== '@ALL') {
                    $acl[1] = PhpString::strtolower($acl[1]);
                }
                if (!in_array($acl[1], $groups, true)) {
                    continue;
                }
                if ($acl[2] > AUTH_DELETE) $acl[2] = AUTH_DELETE; //no admins in the ACL!
                if ($acl[2] > $perm) {
                    $perm = $acl[2];
                }
            }
            if ($perm > -1) {
                //we had a match - return it
                return (int) $perm;
            }
        }

        //still here? do the namespace checks
        if ($ns) {
            $path = $ns . ':*';
        } else {
            $path = '*'; //root document
        }

        do {
            $matches = preg_grep('/^' . preg_quote($path, '/') . '[ \t]+([^ \t]+)[ \t]+/', $AUTH_ACL);
            if (count($matches)) {
                foreach ($matches as $match) {
                    $match = preg_replace('/#.*$/', '', $match); //ignore comments
                    $acl   = preg_split('/[ \t]+/', $match);
                    if (!$auth->isCaseSensitive() && $acl[1] !== '@ALL') {
                        $acl[1] = PhpString::strtolower($acl[1]);
                    }
                    if (!in_array($acl[1], $groups, true)) {
                        continue;
                    }
                    if ($acl[2] > AUTH_DELETE) $acl[2] = AUTH_DELETE; //no admins in the ACL!
                    if ($acl[2] > $perm) {
                        $perm = $acl[2];
                    }
                }
                //we had a match - return it
                if ($perm != -1) {
                    return (int) $perm;
                }
            }
            //get next higher namespace
            $ns = getNS($ns);

            if ($path != '*') {
                $path = $ns . ':*';
                if ($path == ':*') $path = '*';
            } else {
                //we did this already
                //looks like there is something wrong with the ACL
                //break here
                msg('No ACL setup yet! Denying access to everyone.');
                return AUTH_NONE;
            }
        } while (1); //this should never loop endless
        return AUTH_NONE;
    }
}
