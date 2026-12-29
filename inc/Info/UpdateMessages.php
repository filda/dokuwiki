<?php

namespace dokuwiki\Info;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Logger;

/**
 * Messages from upstream about updates and security problems
 */
class UpdateMessages
{
    /**
     * Check for new messages from upstream
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function show()
    {
        global $conf;
        global $INFO;
        global $updateVersion;
        if (!$conf['updatecheck']) return;
        if ($conf['useacl'] && !$INFO['ismanager']) return;

        $cf = getCacheName($updateVersion, '.updmsg');
        $lm = @filemtime($cf);
        $is_http = !str_starts_with(DOKU_MESSAGEURL, 'https');

        // check if new messages needs to be fetched
        if ($lm < time() - (60 * 60 * 24) || $lm < @filemtime(DOKU_INC . DOKU_SCRIPT)) {
            @touch($cf);
            Logger::debug(
                sprintf(
                    'checkUpdateMessages(): downloading messages to %s%s',
                    $cf,
                    $is_http ? ' (without SSL)' : ' (with SSL)'
                )
            );
            $http = new DokuHTTPClient();
            $http->timeout = 12;
            $resp = $http->get(DOKU_MESSAGEURL . $updateVersion);
            if (is_string($resp) && ($resp == '' || str_ends_with(trim($resp), '%'))) {
                // basic sanity check that this is either an empty string response (ie "no messages")
                // or it looks like one of our messages, not WiFi login or other interposed response
                io_saveFile($cf, $resp);
            } else {
                Logger::debug("checkUpdateMessages(): unexpected HTTP response received", $http->error);
            }
        } else {
            Logger::debug("checkUpdateMessages(): messages up to date");
        }

        $data = io_readFile($cf);
        // show messages through the usual message mechanism
        $msgs = explode("\n%\n", $data);
        foreach ($msgs as $msg) {
            if ($msg) msg($msg, 2);
        }
    }
}
