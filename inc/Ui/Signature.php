<?php

namespace dokuwiki\Ui;

use dokuwiki\Input\Input;

/**
 * Signature that the editor inserts
 */
class Signature
{
    /**
     * @param array{userinfo?: array{name?: string, mail?: string}}|null $info
     */
    public function __construct(
        private readonly string $template,
        private readonly string $user,
        private readonly ?array $info
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $conf, $INFO, $INPUT;

        return new self($conf['signature'], $INPUT->server->str('REMOTE_USER'), $INFO);
    }

    /**
     * prepares the signature string as configured in the config
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function get()
    {
        $sig = $this->template;
        $sig = dformat(null, $sig);
        $sig = str_replace('@USER@', $this->user, $sig);
        if (is_null($this->info)) {
            $sig = str_replace(['@NAME@', '@MAIL@'], '', $sig);
        } else {
            $sig = str_replace('@NAME@', $this->info['userinfo']['name'] ?? "", $sig);
            $sig = str_replace('@MAIL@', $this->info['userinfo']['mail'] ?? "", $sig);
        }
        $sig = str_replace('@DATE@', dformat(), $sig);
        $sig = str_replace('\\\\n', '\\n', $sig);
        return json_encode($sig, JSON_THROW_ON_ERROR);
    }
}
