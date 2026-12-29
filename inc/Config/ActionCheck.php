<?php

namespace dokuwiki\Config;

use dokuwiki\Extension\AuthPlugin;

/**
 * Which actions are disabled
 */
class ActionCheck
{
    /** @var string[]|null */
    protected ?array $disabled = null;

    /**
     * @param string $disableActions the disabled actions, separated by commas
     * @param bool $openRegister legacy option, false disables the action register
     * @param bool $resendPassword legacy option, false disables the action resendpwd
     * @param bool $subscribers legacy option, false disables the action subscribe
     */
    public function __construct(
        protected readonly string $disableActions,
        protected readonly ?AuthPlugin $auth,
        protected readonly bool $openRegister = true,
        protected readonly bool $resendPassword = true,
        protected readonly bool $subscribers = true
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;
        global $auth;

        return new self(
            (string)$conf['disableactions'],
            $auth instanceof AuthPlugin ? $auth : null,
            (bool)($conf['openregister'] ?? true),
            (bool)($conf['resendpasswd'] ?? true),
            (bool)($conf['subscribers'] ?? true)
        );
    }

    /**
     * check if the given action was disabled in config
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function isEnabled(string $action): bool
    {
        $this->disabled ??= $this->findDisabled();
        return !in_array($action, $this->disabled, true);
    }

    /**
     * @return string[]
     */
    protected function findDisabled(): array
    {
        $available = [
            'register' => $this->openRegister && $this->canDo('addUser'),
            'resendpwd' => $this->resendPassword && $this->canDo('modPass'),
            'subscribe' => $this->subscribers && $this->auth instanceof AuthPlugin,
            'profile' => $this->canDo('Profile'),
            'profile_delete' => $this->canDo('delUser'),
            'login' => $this->auth instanceof AuthPlugin,
            'logout' => $this->canDo('logout'),
        ];

        return [
            ...array_map(trim(...), explode(',', $this->disableActions)),
            ...array_keys($available, false, true)
        ];
    }

    protected function canDo(string $capability): bool
    {
        return $this->auth instanceof AuthPlugin && $this->auth->canDo($capability);
    }
}
