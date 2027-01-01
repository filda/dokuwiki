<?php

namespace dokuwiki\Ui\Media;

use dokuwiki\Input\Input;

/**
 * How the media manager lists and sorts the files
 */
class DisplaySettings
{
    public function __construct(private readonly Input $input)
    {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $INPUT;

        return new self($INPUT);
    }

    /**
     * Returns type of sorting for the list of files in media manager
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @return string - sort type
     */
    public function getSortType()
    {
        return $this->getParam('sort', ['default' => 'name', 'date']);
    }

    /**
     * Returns type of listing for the list of files in media manager
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @return string - list type
     */
    public function getListType()
    {
        return $this->getParam('list', ['default' => 'thumbs', 'rows']);
    }

    /**
     * Get display parameters
     *
     * @param string $param   name of parameter
     * @param array  $values  allowed values, where default value has index key 'default'
     * @return string the parameter value
     */
    public function getParam($param, $values)
    {
        if (in_array($this->input->str($param), $values)) {
            // FIXME: Set cookie
            return $this->input->str($param);
        }
        $val = get_doku_pref($param, $values['default']);
        if (!in_array($val, $values)) {
            return $values['default'];
        }
        return $val;
    }
}
