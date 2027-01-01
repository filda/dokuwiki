<?php

namespace dokuwiki\Info;

use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Utf8\PhpString;

/**
 * Messages for the user
 */
class Messages
{
    /**
     * @param array{ismanager: bool, isadmin: bool, userinfo?: array<string, mixed>}|null $info
     */
    public function __construct(private readonly ?array $info, private readonly ?AuthPlugin $auth)
    {
    }

    public static function fromRequest(): self
    {
        global $INFO, $auth;

        return new self($INFO, $auth instanceof AuthPlugin ? $auth : null);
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
    public static function add($message, $lvl = 0, $line = '', $file = '', $allow = MSG_PUBLIC)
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
                    echo "ERROR(" . $msgdata['lvl'] . ") " . $msgdata['msg'] . "\n"; // NOSONAR callers may pass HTML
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
    public function isAllowed($msg)
    {
        // is the message public? - everyone and anyone can see it
        if (empty($msg['allow']) || ($msg['allow'] == MSG_PUBLIC)) return true;

        // restricted msg, but no authentication
        if (!$this->auth instanceof AuthPlugin) return false;

        switch ($msg['allow']) {
            case MSG_USERS_ONLY:
                return !empty($this->info['userinfo']);

            case MSG_MANAGERS_ONLY:
                return $this->info['ismanager'];

            case MSG_ADMINS_ONLY:
                return $this->info['isadmin'];

            default:
                trigger_error(
                    'invalid msg allow restriction.  msg="' . $msg['msg'] . '" allow=' . $msg['allow'] . '"',
                    E_USER_WARNING
                );
                return $this->info['isadmin'];
        }
    }
}
