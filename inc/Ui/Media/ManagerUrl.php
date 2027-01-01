<?php

namespace dokuwiki\Ui\Media;

/**
 * Addresses of the media manager
 */
class ManagerUrl
{
    /**
     * Build link based on the current, adding/rewriting parameters
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param array|bool $params
     * @param string     $amp           separator
     * @param bool       $abs           absolute url?
     * @param bool       $params_array  return the parmeters array?
     * @return string|array - link or link parameters
     */
    public static function get($params = false, $amp = '&amp;', $abs = false, $params_array = false)
    {
        global $ID;
        global $INPUT;

        $gets = ['do' => 'media'];
        $media_manager_params = ['tab_files', 'tab_details', 'image', 'ns', 'list', 'sort'];
        foreach ($media_manager_params as $x) {
            if ($INPUT->has($x)) $gets[$x] = $INPUT->str($x);
        }

        if ($params) {
            if (isset($params['ns'])) {
                $params['ns'] = (string)$params['ns'];
            }
            $gets = $params + $gets;
        }
        unset($gets['id']);
        if (isset($gets['delete'])) {
            unset($gets['image']);
            unset($gets['tab_details']);
        }

        if ($params_array) return $gets;

        return wl($ID, $gets, $abs, $amp);
    }
}
