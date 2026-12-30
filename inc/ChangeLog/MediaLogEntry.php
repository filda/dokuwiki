<?php

namespace dokuwiki\ChangeLog;

use dokuwiki\Input\Input;

/**
 * Adds entries to the media changelog
 */
class MediaLogEntry
{
    /**
     * Adds an entry to the media changelog
     *
     * @author Michael Hamann <michael@content-space.de>
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Esther Brunner <wikidesign@gmail.com>
     * @author Ben Coburn <btcoburn@silicodon.net>
     *
     * @param int    $date      Timestamp of the change
     * @param String $id        Name of the affected page
     * @param String $type      Type of the change see DOKU_CHANGE_TYPE_*
     * @param String $summary   Summary of the change
     * @param mixed  $extra     In case of a revert the revision (timestamp) of the reverted page
     * @param array  $flags     Additional flags in a key value array.
     *                             Available flags:
     *                             - (none, so far)
     * @param null|int $sizechange Change of filesize
     */
    public static function add(
        $date,
        $id,
        $type = DOKU_CHANGE_TYPE_EDIT,
        $summary = '',
        $extra = '',
        $flags = null,
        $sizechange = null
) {
        /** @var Input $INPUT */
        global $INPUT;

        // check for special flags as keys
        if (!is_array($flags)) $flags = [];
        $flagExternalEdit = isset($flags['ExternalEdit']);

        $id = cleanid($id);

        if (!$date) $date = time(); //use current time if none supplied
        $remote = ($flagExternalEdit) ? '127.0.0.1' : clientIP(true);
        $user   = ($flagExternalEdit) ? '' : $INPUT->server->str('REMOTE_USER');
        $sizechange = ($sizechange === null) ? '' : (int)$sizechange;

        // update changelog file and get the added entry
        (new MediaChangeLog($id, 1024))->addLogEntry([
            'date'       => $date,
            'ip'         => $remote,
            'type'       => $type,
            'id'         => $id,
            'user'       => $user,
            'sum'        => $summary,
            'extra'      => $extra,
            'sizechange' => $sizechange,
        ]);
    }
}
