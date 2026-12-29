<?php

namespace dokuwiki\Config;

use dokuwiki\Extension\AuthPlugin;

/**
 * Which actions are disabled
 */
class ActionCheck
{
    /**
     * check if the given action was disabled in config
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @param string $action
     * @returns boolean true if enabled, false if disabled
     */
    public static function isEnabled($action)
    {
        static $disabled = null;
        if (is_null($disabled) || defined('SIMPLE_TEST')) {
            global $conf;
            /** @var AuthPlugin $auth */
            global $auth;

            // prepare disabled actions array and handle legacy options
            $disabled = explode(',', $conf['disableactions']);
            $disabled = array_map(trim(...), $disabled);
            if (
                (isset($conf['openregister']) && !$conf['openregister']) || !$auth instanceof AuthPlugin
                || !$auth->canDo('addUser')
            ) {
                $disabled[] = 'register';
            }
            if (
                (isset($conf['resendpasswd']) && !$conf['resendpasswd']) || !$auth instanceof AuthPlugin
                || !$auth->canDo('modPass')
            ) {
                $disabled[] = 'resendpwd';
            }
            if ((isset($conf['subscribers']) && !$conf['subscribers']) || !$auth instanceof AuthPlugin) {
                $disabled[] = 'subscribe';
            }
            if (!$auth instanceof AuthPlugin || !$auth->canDo('Profile')) {
                $disabled[] = 'profile';
            }
            if (!$auth instanceof AuthPlugin || !$auth->canDo('delUser')) {
                $disabled[] = 'profile_delete';
            }
            if (!$auth instanceof AuthPlugin) {
                $disabled[] = 'login';
            }
            if (!$auth instanceof AuthPlugin || !$auth->canDo('logout')) {
                $disabled[] = 'logout';
            }
            $disabled = array_unique($disabled);
        }

        return !in_array($action, $disabled);
    }
}
