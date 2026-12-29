<?php

/**
 * Information and debugging functions
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Debug\DebugHelper;
use dokuwiki\Debug\Dump;
use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Info\HealthCheck;
use dokuwiki\Info\Runtime;
use dokuwiki\Info\UpdateMessages;
use dokuwiki\Info\Version;
use dokuwiki\Logger;
use dokuwiki\Utf8\PhpString;

if (!defined('DOKU_MESSAGEURL')) {
    if (in_array('ssl', stream_get_transports())) {
        define('DOKU_MESSAGEURL', 'https://update.dokuwiki.org/check/');
    } else {
        define('DOKU_MESSAGEURL', 'http://update.dokuwiki.org/check/');
    }
}

/**
 * Check for new messages from upstream
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function checkUpdateMessages()
{
    global $conf, $INFO, $updateVersion;
    if (!$conf['updatecheck'] || ($conf['useacl'] && !$INFO['ismanager'])) {
        return;
    }

    $messages = new UpdateMessages(
        DOKU_MESSAGEURL . $updateVersion,
        getCacheName($updateVersion, '.updmsg'),
        DOKU_INC . DOKU_SCRIPT
    );
    foreach ($messages->get() as $message) {
        msg($message, 2);
    }
}


/**
 * Return DokuWiki's version (split up in date and type)
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function getVersionData()
{
    global $updateVersion;
    return (new Version(DOKU_INC, (string)$updateVersion))->getData();
}

/**
 * Return DokuWiki's version
 *
 * This returns the version in the form "Type Date (SHA)". Where type is either
 * "Release" or "Git" and date is the date of the release or the date of the
 * last commit. SHA is the short SHA of the last commit - this is only added on
 * git checkouts.
 *
 * If no version can be determined "snapshot? update version XX" is returned.
 * Where XX represents the update version number set in doku.php.
 *
 * @return string The version string e.g. "Release 2023-04-04a"
 * @author Anika Henke <anika@selfthinker.org>
 */
function getVersion()
{
    global $updateVersion;
    return (new Version(DOKU_INC, (string)$updateVersion))->getString();
}

/**
 * Get some data about the environment this wiki is running in
 *
 * @return array
 */
function getRuntimeVersions()
{
    return (new Runtime())->getVersions();
}

/**
 * Get informational data about the linux distribution this wiki is running on
 *
 * @see https://gist.github.com/natefoo/814c5bf936922dad97ff
 * @return array an os-release array, might be empty
 */
function getOsRelease()
{
    return (new Runtime())->getOsRelease();
}


/**
 * Run a few sanity checks
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function check()
{
    global $conf, $INFO, $INPUT, $config_cascade, $updateVersion;

    $check = new HealthCheck(
        $conf,
        $INFO,
        $INPUT->server->str('REMOTE_USER'),
        new Version(DOKU_INC, (string)$updateVersion),
        DOKU_CONF,
        $config_cascade['plainauth.users']['default'] ?? ''
    );
    foreach ($check->run() as [$message, $level]) {
        msg($message, $level);
    }
}

/**
 * Display a message to the user
 *
 * If HTTP headers were not sent yet the message is added
 * to the global message array else it's printed directly
 * using html_msgarea()
 *
 * Triggers INFOUTIL_MSG_SHOW
 *
 * @param string $message
 * @param int $lvl -1 = error, 0 = info, 1 = success, 2 = notify
 * @param string $line line number
 * @param string $file file number
 * @param int $allow who's allowed to see the message, see MSG_* constants
 * @see html_msgarea()
 */
function msg($message, $lvl = 0, $line = '', $file = '', $allow = MSG_PUBLIC)
{
    global $MSG, $MSG_shown;
    static $errors = [
        -1 => 'error',
        0 => 'info',
        1 => 'success',
        2 => 'notify',
    ];

    $msgdata = [
        'msg' => $message,
        'lvl' => $errors[$lvl],
        'allow' => $allow,
        'line' => $line,
        'file' => $file,
    ];

    $evt = new Event('INFOUTIL_MSG_SHOW', $msgdata);
    if ($evt->advise_before()) {
        /* Show msg normally - event could suppress message show */
        if ($msgdata['line'] || $msgdata['file']) {
            $basename = PhpString::basename($msgdata['file']);
            $msgdata['msg'] .= ' [' . $basename . ':' . $msgdata['line'] . ']';
        }

        if (!isset($MSG)) $MSG = [];
        $MSG[] = $msgdata;
        if (isset($MSG_shown) || headers_sent()) {
            if (function_exists('html_msgarea')) {
                html_msgarea();
            } else {
                echo "ERROR(" . $msgdata['lvl'] . ") " . $msgdata['msg'] . "\n";
            }
            unset($GLOBALS['MSG']);
        }
    }
    $evt->advise_after();
    unset($evt);
}

/**
 * Determine whether the current user is allowed to view the message
 * in the $msg data structure
 *
 * @param array $msg dokuwiki msg structure:
 *              msg   => string, the message;
 *              lvl   => int, level of the message (see msg() function);
 *              allow => int, flag used to determine who is allowed to see the message, see MSG_* constants
 * @return bool
 */
function info_msg_allowed($msg)
{
    global $INFO, $auth;

    // is the message public? - everyone and anyone can see it
    if (empty($msg['allow']) || ($msg['allow'] == MSG_PUBLIC)) return true;

    // restricted msg, but no authentication
    if (!$auth instanceof AuthPlugin) return false;

    switch ($msg['allow']) {
        case MSG_USERS_ONLY:
            return !empty($INFO['userinfo']);

        case MSG_MANAGERS_ONLY:
            return $INFO['ismanager'];

        case MSG_ADMINS_ONLY:
            return $INFO['isadmin'];

        default:
            trigger_error(
                'invalid msg allow restriction.  msg="' . $msg['msg'] . '" allow=' . $msg['allow'] . '"',
                E_USER_WARNING
            );
            return $INFO['isadmin'];
    }
}

/**
 * print debug messages
 *
 * little function to print the content of a var
 *
 * @param string $msg
 * @param bool $hidden
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function dbg($msg, $hidden = false)
{
    Dump::show($msg, $hidden);
}

/**
 * Print info to debug log file
 *
 * @param string $msg
 * @param string $header
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @deprecated 2020-08-13
 */
function dbglog($msg, $header = '')
{
    dbg_deprecated('\\dokuwiki\\Logger');

    // was the msg as single line string? use it as header
    if ($header === '' && is_string($msg) && !str_contains($msg, "\n")) {
        $header = $msg;
        $msg = '';
    }

    Logger::getInstance(Logger::LOG_DEBUG)->log(
        $header,
        $msg
    );
}

/**
 * Log accesses to deprecated fucntions to the debug log
 *
 * @param string $alternative The function or method that should be used instead
 * @triggers INFO_DEPRECATION_LOG
 */
function dbg_deprecated($alternative = '')
{
    DebugHelper::dbgDeprecatedFunction($alternative, 2);
}

/**
 * Print a reversed, prettyprinted backtrace
 *
 * @author Gary Owen <gary_owen@bigfoot.com>
 */
function dbg_backtrace()
{
    // without the call of this function
    return Dump::backtrace(array_slice(debug_backtrace(), 1));
}

/**
 * Remove all data from an array where the key seems to point to sensitive data
 *
 * This is used to remove passwords, mail addresses and similar data from the
 * debug output
 *
 * @param array $data
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function debug_guard(&$data)
{
    Dump::guard($data);
}
