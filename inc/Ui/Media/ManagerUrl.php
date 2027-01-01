<?php

namespace dokuwiki\Ui\Media;

use dokuwiki\Input\Input;

/**
 * Addresses of the media manager
 */
class ManagerUrl
{
    public function __construct(private readonly Input $input, private readonly ?string $page)
    {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $ID, $INPUT;

        return new self($INPUT, $ID);
    }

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
    public function get($params = false, $amp = '&amp;', $abs = false, $params_array = false)
    {
        $gets = ['do' => 'media'];
        $media_manager_params = ['tab_files', 'tab_details', 'image', 'ns', 'list', 'sort'];
        foreach ($media_manager_params as $x) {
            if ($this->input->has($x)) $gets[$x] = $this->input->str($x);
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

        return wl($this->page, $gets, $abs, $amp);
    }
}
