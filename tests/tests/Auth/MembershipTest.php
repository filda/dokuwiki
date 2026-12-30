<?php

namespace dokuwiki\test\Auth;

use dokuwiki\Auth\Membership;
use dokuwiki\test\mock\AuthCaseInsensitivePlugin;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\test\mock\AuthUserDataPlugin;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Users and groups in a comma separated list
 */
class MembershipTest extends DokuWikiTest
{
    /**
     * @return array<string, array{string, string, list<string|int>, bool}>
     */
    public static function provideMembers(): array
    {
        return [
            'user' => ['bob, jane', 'jane', [], true],
            'group' => ['bob,@web team', 'jane', ['user', 'web team'], true],
            'everybody' => ['bob,@ALL', '', [], true],
            'nobody' => ['', 'jane', ['user'], false],
            'empty entries' => [' , ,', '', [''], false],
            'user is not a group' => ['@jane', 'jane', [], false],
            'group is not a user' => ['user', 'jane', ['user'], false],
            'different case' => ['Jane,@User', 'jane', ['user'], false],
            'number' => ['1000', '1e3', [], false],
            'numeric group' => ['@1000', 'jane', [1000], true],
        ];
    }

    /**
     * @param list<string|int> $groups
     */
    #[DataProvider('provideMembers')]
    public function testMember(string $list, string $user, array $groups, bool $expected): void
    {
        $this->assertSame($expected, (new Membership(new AuthRecordingPlugin()))->isMember($list, $user, $groups));
    }

    public function testCaseInsensitiveBackend(): void
    {
        $membership = new Membership(new AuthCaseInsensitivePlugin());

        $this->assertTrue($membership->isMember('Jane', 'jANE', []));
        $this->assertTrue($membership->isMember('@Žluté', '', ['žLUTÉ']));
        $this->assertFalse($membership->isMember('@all', 'jane', []));
    }

    public function testNamesAreCleanedByTheBackend(): void
    {
        $membership = new Membership(new AuthUserDataPlugin());

        $this->assertTrue($membership->isMember('jane', ' jane ', []));
    }
}
