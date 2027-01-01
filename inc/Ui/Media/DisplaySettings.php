<?php

namespace dokuwiki\Ui\Media;

/**
 * How the media manager lists and sorts the files
 */
class DisplaySettings
{
    /**
     * Returns type of sorting for the list of files in media manager
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @return string - sort type
     */
    public static function getSortType()
    {
        return self::getParam('sort', ['default' => 'name', 'date']);
    }

    /**
     * Returns type of listing for the list of files in media manager
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @return string - list type
     */
    public static function getListType()
    {
        return self::getParam('list', ['default' => 'thumbs', 'rows']);
    }

    /**
     * Get display parameters
     *
     * @param string $param   name of parameter
     * @param array  $values  allowed values, where default value has index key 'default'
     * @return string the parameter value
     */
    public static function getParam($param, $values)
    {
        global $INPUT;
        if (in_array($INPUT->str($param), $values)) {
            // FIXME: Set cookie
            return $INPUT->str($param);
        }
        $val = get_doku_pref($param, $values['default']);
        if (!in_array($val, $values)) {
            return $values['default'];
        }
        return $val;
    }
}
