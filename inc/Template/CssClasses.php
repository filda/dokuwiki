<?php

namespace dokuwiki\Template;

use dokuwiki\Input\Input;

/**
 * CSS classes that describe the page
 */
class CssClasses
{
    public function __construct(
        private readonly string $page,
        private readonly string $action,
        private readonly string $template,
        private readonly string $startPage,
        private readonly bool $loggedIn,
        private readonly bool $exists
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $ACT, $conf, $ID, $INFO, $INPUT;

        return new self(
            (string)$ID,
            (string)$ACT,
            $conf['template'],
            $conf['start'],
            $INPUT->server->bool('REMOTE_USER'),
            !empty($INFO['exists'])
        );
    }

    /**
     * Return useful layout classes
     *
     * @return string
     *
     * @author Anika Henke <anika@selfthinker.org>
     */
    public function get()
    {
        $classes = [
            'dokuwiki',
            'mode_' . $this->action,
            'tpl_' . $this->template,
            $this->loggedIn ? 'loggedIn' : '',
            $this->exists ? '' : 'notFound',
            ($this->page == $this->startPage) ? 'home' : ''
        ];
        return implode(' ', $classes);
    }
}
