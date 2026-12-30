<?php

namespace dokuwiki\Id;

use dokuwiki\Extension\Event;

/**
 * Pages hidden by the option hidepages
 */
class HiddenPages
{
    /**
     * Checks a pageid against $conf['hidepages']
     *
     * @author Andreas Gohr <gohr@cosmocode.de>
     *
     * @param string $id page id
     * @return bool
     */
    public static function isHidden($id)
    {
        $data = ['id' => $id, 'hidden' => false];
        Event::createAndTrigger('PAGEUTILS_ID_HIDEPAGE', $data, '_isHiddenPage');
        return $data['hidden'];
    }

    /**
     * callback checks if page is hidden
     *
     * @param array $data event data    - see isHiddenPage()
     */
    public static function check(&$data)
    {
        global $conf;
        global $ACT;

        if ($data['hidden']) return;
        if (empty($conf['hidepages'])) return;
        if ($ACT == 'admin') return;

        if (preg_match('/' . $conf['hidepages'] . '/ui', ':' . $data['id'])) {
            $data['hidden'] = true;
        }
    }

    /**
     * Reverse of isHiddenPage
     *
     * @author Andreas Gohr <gohr@cosmocode.de>
     *
     * @param string $id page id
     * @return bool
     */
    public static function isVisible($id)
    {
        return !self::isHidden($id);
    }
}
