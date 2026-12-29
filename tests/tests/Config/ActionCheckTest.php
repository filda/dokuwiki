<?php

namespace dokuwiki\test\Config;

use dokuwiki\Config\ActionCheck;
use dokuwiki\Extension\AuthPlugin;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class ActionCheckTest extends DokuWikiTest
{
    private const ACCOUNT_ACTIONS = [
        'register', 'resendpwd', 'subscribe', 'profile', 'profile_delete', 'login', 'logout',
    ];

    /**
     * @param string[] $capabilities
     */
    private function auth(array $capabilities): AuthPlugin
    {
        $auth = $this->createStub(AuthPlugin::class);
        $auth->method('canDo')->willReturnCallback(
            static fn(string $capability): bool => in_array($capability, $capabilities, true)
        );
        return $auth;
    }

    /**
     * @return string[] the enabled account actions
     */
    private function enabled(ActionCheck $check): array
    {
        return array_values(array_filter(self::ACCOUNT_ACTIONS, $check->isEnabled(...)));
    }

    public function testDisabledActions(): void
    {
        $check = new ActionCheck('index, recent ,profile', $this->auth(['Profile', 'logout']));

        $this->assertFalse($check->isEnabled('index'));
        $this->assertFalse($check->isEnabled('recent'));
        $this->assertTrue($check->isEnabled('search'));
        $this->assertSame(['subscribe', 'login', 'logout'], $this->enabled($check));
    }

    public function testWithoutAuth(): void
    {
        $check = new ActionCheck('', null);

        $this->assertSame([], $this->enabled($check));
        $this->assertTrue($check->isEnabled('show'));
    }

    /**
     * @return array<string, array{string[], string[]}>
     */
    public static function provideCapabilities(): array
    {
        return [
            'none' => [[], ['subscribe', 'login']],
            'addUser' => [['addUser'], ['register', 'subscribe', 'login']],
            'modPass' => [['modPass'], ['resendpwd', 'subscribe', 'login']],
            'Profile' => [['Profile'], ['subscribe', 'profile', 'login']],
            'delUser' => [['delUser'], ['subscribe', 'profile_delete', 'login']],
            'logout' => [['logout'], ['subscribe', 'login', 'logout']],
        ];
    }

    /**
     * @param string[] $capabilities
     * @param string[] $expected
     */
    #[DataProvider('provideCapabilities')]
    public function testCapabilities(array $capabilities, array $expected): void
    {
        $this->assertSame($expected, $this->enabled(new ActionCheck('', $this->auth($capabilities))));
    }

    public function testLegacyOptions(): void
    {
        $auth = $this->auth(['addUser', 'modPass']);

        $this->assertSame(
            ['resendpwd', 'subscribe', 'login'],
            $this->enabled(new ActionCheck('', $auth, openRegister: false))
        );
        $this->assertSame(
            ['register', 'subscribe', 'login'],
            $this->enabled(new ActionCheck('', $auth, resendPassword: false))
        );
        $this->assertSame(
            ['register', 'resendpwd', 'login'],
            $this->enabled(new ActionCheck('', $auth, subscribers: false))
        );
    }

    public function testFromConfig(): void
    {
        global $conf;
        global $auth;
        $auth = $this->auth(['addUser', 'modPass']);
        $conf['disableactions'] = 'index';
        unset($conf['openregister'], $conf['resendpasswd'], $conf['subscribers']);

        $check = ActionCheck::fromConfig();
        $this->assertFalse($check->isEnabled('index'));
        $this->assertSame(['register', 'resendpwd', 'subscribe', 'login'], $this->enabled($check));

        $conf['openregister'] = 0;
        $conf['resendpasswd'] = 0;
        $conf['subscribers'] = 0;
        $this->assertSame(['login'], $this->enabled(ActionCheck::fromConfig()));

        $auth = false;
        $this->assertSame([], $this->enabled(ActionCheck::fromConfig()));
    }
}
