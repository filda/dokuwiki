<?php

namespace dokuwiki\ChangeLog;

use dokuwiki\Input\Input;

/**
 * Adds entries to the media changelog
 *
 * @author Michael Hamann <michael@content-space.de>
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Esther Brunner <wikidesign@gmail.com>
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
class MediaLogEntry
{
    /**
     * @param string $ip   Address of the one who made the change
     * @param string $user Login of the one who made the change
     */
    public function __construct(private readonly string $ip, private readonly string $user)
    {
    }

    /**
     * For a change made by the current request
     */
    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $INPUT;

        return new self(clientIP(true), $INPUT->server->str('REMOTE_USER'));
    }

    /**
     * For a change made outside of the wiki
     */
    public static function externalEdit(): self
    {
        return new self('127.0.0.1', '');
    }

    /**
     * @param int      $date       Timestamp of the change, 0 for the current time
     * @param string   $id         Name of the affected media file
     * @param string   $type       Type of the change see DOKU_CHANGE_TYPE_*
     * @param string   $summary    Summary of the change
     * @param mixed    $extra      In case of a revert the revision (timestamp) of the reverted file
     * @param null|int $sizechange Change of filesize
     */
    public function add(
        int $date,
        string $id,
        string $type = DOKU_CHANGE_TYPE_EDIT,
        string $summary = '',
        mixed $extra = '',
        ?int $sizechange = null
    ): void {
        $id = cleanID($id);

        (new MediaChangeLog($id, 1024))->addLogEntry([
            'date'       => $date ?: time(),
            'ip'         => $this->ip,
            'type'       => $type,
            'id'         => $id,
            'user'       => $this->user,
            'sum'        => $summary,
            'extra'      => $extra,
            'sizechange' => $sizechange ?? '',
        ]);
    }
}
