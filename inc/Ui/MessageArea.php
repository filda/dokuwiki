<?php

namespace dokuwiki\Ui;

/**
 * Shows the collected messages
 */
class MessageArea
{
    /**
     * Prints the global message array
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function show()
    {
        global $MSG, $MSG_shown;
        /** @var array $MSG */
        // store if the global $MSG has already been shown and thus HTML output has been started
        $MSG_shown = true;

        if (!isset($MSG)) return;

        $shown = [];
        foreach ($MSG as $msg) {
            $hash = md5($msg['msg']); // NOSONAR only finds duplicates
            if (isset($shown[$hash])) continue; // skip double messages
            if (info_msg_allowed($msg)) {
                echo '<div class="' . $msg['lvl'] . '">';
                echo $msg['msg'];
                echo '</div>';
            }
            $shown[$hash] = 1;
        }

        unset($GLOBALS['MSG']);
    }
}
