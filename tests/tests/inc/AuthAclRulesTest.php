<?php

namespace dokuwiki\test\inc;

use dokuwiki\Extension\Event;
use dokuwiki\test\mock\AuthCaseInsensitivePlugin;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Reading of the ACL file and choosing the rule for a page
 */
class AuthAclRulesTest extends DokuWikiTest
{
    use MessageCollector;

    private string $file;

    public function setUp(): void
    {
        parent::setUp();
        global $auth, $conf, $AUTH_ACL, $USERINFO, $config_cascade;
        $auth = new AuthRecordingPlugin();
        $conf['useacl'] = 1;
        $conf['superuser'] = 'boss,@admin';
        $AUTH_ACL = [];
        $USERINFO = null;
        unset($_SERVER['REMOTE_USER']);
        $this->collectMessages();
        $this->file = self::getTmpDir() . '/acl-rules.php';
        $config_cascade['acl']['default'] = $this->file;
    }

    protected function tearDown(): void
    {
        if (file_exists($this->file)) {
            unlink($this->file);
        }
        parent::tearDown();
    }

    /**
     * @param string[] $groups
     */
    private function login(string $user, array $groups): void
    {
        global $USERINFO;
        $_SERVER['REMOTE_USER'] = $user;
        $USERINFO = ['grps' => $groups];
    }

    /**
     * @param string[] $rules
     */
    private function setRules(array $rules): void
    {
        global $AUTH_ACL;
        $AUTH_ACL = $rules;
    }

    /**
     * @return array<string, array{string, string[]}>
     */
    public static function provideFiles(): array
    {
        return [
            'empty file' => ['', []],
            'comments and blank lines' => ["# acl.auth.php\n#* @ALL 1\n\n \t \n  # more\n", []],
            'spaces and tabs' => ["*   @ALL   1\nns:* \t @user \t 2\n", ["*\t@ALL   1", "ns:*\t@user \t 2"]],
            'space around the rule' => ["  *\t@ALL\t1  \r\n", ["*\t@ALL\t1"]],
            'comment behind the rule' => ["*\t@ALL\t1 # read\n", ["*\t@ALL\t1 # read"]],
            'user' => ["user:%USER%:*\t%USER%\t16\n", ["user:john.doe:*\tjohn%2edoe\t16"]],
            'user in the page only' => ["user:%USER%:*\t@ALL\t0\n", ["user:john.doe:*\t@ALL\t0"]],
            'user in the name only' => ["drafts:*\t%USER%\t8\n", ["drafts:*\tjohn%2edoe\t8"]],
            'groups' => [
                "group:%GROUP%:*\t%GROUP%\t8\n*\t@ALL\t1\n",
                ["group:web_team:*\t@web%20team\t8", "group:user:*\t@user\t8", "*\t@ALL\t1"],
            ],
            'user and groups' => [
                "%GROUP%:%USER%\t%GROUP%\t2\n",
                ["web_team:john.doe\t@web%20team\t2", "user:john.doe\t@user\t2"],
            ],
            'order' => ["b\t@ALL\t1\na\t@ALL\t2\nb\t@ALL\t1\n", ["b\t@ALL\t1", "a\t@ALL\t2", "b\t@ALL\t1"]],
        ];
    }

    /**
     * @param string[] $expected
     */
    #[DataProvider('provideFiles')]
    public function testLoad(string $content, array $expected): void
    {
        file_put_contents($this->file, $content);
        $this->login('John.Doe', ['Web Team', 'user']);
        $expected = str_replace(['john%2edoe', '@web%20team'], ['John%2eDoe', '@Web%20Team'], $expected);

        $this->assertSame($expected, auth_loadACL());
    }

    public function testLoadForUserWithoutGroups(): void
    {
        file_put_contents($this->file, "a\t%GROUP%\t1\nb\t%USER%\t2\nc\t@ALL\t4\n");
        $this->login('jane', []);

        $this->assertSame(["b\tjane\t2", "c\t@ALL\t4"], auth_loadACL());
    }

    /**
     * @return array<string, array{string, string[], string, string, int}>
     */
    public static function provideRules(): array
    {
        $tree = ["*\t@ALL\t1", "a:*\t@ALL\t2", "a:b:c:*\t@ALL\t4", "a:b:c:page\t@ALL\t8"];

        return [
            'page' => ['a:b:c:page', $tree, '', '', AUTH_UPLOAD],
            'its namespace' => ['a:b:c:other', $tree, '', '', AUTH_CREATE],
            'namespace two levels up' => ['a:b:x:y', $tree, '', '', AUTH_EDIT],
            'namespace itself' => ['a:b:c:*', $tree, '', '', AUTH_CREATE],
            'page named like a namespace' => ['a:b:c', $tree, '', '', AUTH_EDIT],
            'root' => ['start', $tree, '', '', AUTH_READ],
            'no page' => ['', $tree, '', '', AUTH_READ],
            'namespace with the same beginning' => ['ab:page', $tree, '', '', AUTH_READ],
            'longer name of the page' => ['a:b:c:page2', $tree, '', '', AUTH_CREATE],
            'special characters are no pattern' => ['a.b', ["*\t@ALL\t1", "axb\t@ALL\t8"], '', '', AUTH_READ],
            'special characters match' => ['a.b/c', ["*\t@ALL\t1", "a.b/c\t@ALL\t8"], '', '', AUTH_UPLOAD],
            'spaces' => ['page', ["*  @ALL  1", "page   @user  2"], 'jane', 'user', AUTH_EDIT],
            'user before the group' => ['page', ["*\t@user\t8", "*\tjane\t1"], 'jane', 'user', AUTH_UPLOAD],
            'user is not a group' => ['page', ["*\t@ALL\t0", "*\t@jane\t8"], 'jane', '', AUTH_NONE],
            'group is not a user' => ['page', ["*\t@ALL\t0", "*\tuser\t8"], 'jane', 'user', AUTH_NONE],
            'case of the user' => ['page', ["*\t@ALL\t0", "*\tJane\t8"], 'jane', '', AUTH_NONE],
            'group named ALL' => ['page', ["*\t@ALL\t1"], 'jane', 'ALL', AUTH_READ],
            'numeric names' => ['page', ["*\t@ALL\t0", "*\t1e3\t8"], '1000', '', AUTH_NONE],
            'rule for others does not hide the parent' => ['a:x', ["*\t@ALL\t1", "a:*\tbob\t0"], 'jane', '', AUTH_READ],
            'nothing allowed on the page' => ['a:x', ["*\t@ALL\t8", "a:x\tjane\t0"], 'jane', '', AUTH_NONE],
            'word instead of a number' => ['page', ["*\t@ALL\tread"], 'jane', '', AUTH_NONE],
            'word next to a number' => ['page', ["*\t@ALL\tnone", "*\tjane\t2"], 'jane', '', AUTH_EDIT],
            'word hides the parent' => ['a:x', ["*\t@ALL\t8", "a:*\t@ALL\tnone"], 'jane', '', AUTH_NONE],
            'admin is not possible' => ['page', ["*\t@ALL\t255"], 'jane', '', AUTH_DELETE],
            'negative number' => ['a:x', ["*\t@ALL\t1", "a:*\t@ALL\t-1"], 'jane', '', AUTH_READ],
            'superuser' => ['page', ["*\t@ALL\t0"], 'boss', '', AUTH_ADMIN],
            'superuser by group' => ['page', [], 'jane', 'admin', AUTH_ADMIN],
        ];
    }

    /**
     * @param string[] $rules
     */
    #[DataProvider('provideRules')]
    public function testPermission(string $id, array $rules, string $user, string $group, int $expected): void
    {
        $this->setRules($rules);

        $this->assertSame($expected, auth_aclcheck($id, $user, $group === '' ? [] : [$group]));
        $this->assertSame([], $this->messages);
    }

    public function testNoRulesAtAll(): void
    {
        $this->assertSame(AUTH_NONE, auth_aclcheck('a:b:page', 'jane', ['user']));
        $this->assertSame(['No ACL setup yet! Denying access to everyone.'], $this->messages);
        $this->assertSame(['info'], $this->messageLevels);
    }

    public function testCaseInsensitiveBackend(): void
    {
        global $auth;
        $auth = new AuthCaseInsensitivePlugin();
        $this->setRules(["*\t@ALL\t0", "*\tJane\t2", "team:*\t@Web%20Team\t8"]);

        $this->assertSame(AUTH_EDIT, auth_aclcheck('page', 'JANE', []));
        $this->assertSame(AUTH_UPLOAD, auth_aclcheck('team:page', 'bob', ['WEB team']));
        $this->assertSame(AUTH_NONE, auth_aclcheck('page', 'bob', ['all']));
        $this->assertSame(AUTH_ADMIN, auth_aclcheck('page', 'BOSS', []));
    }

    public function testMissingUserIsTheCurrentOneForTheSuperuser(): void
    {
        $this->setRules(["*\t@ALL\t1"]);
        // @phpstan-ignore argument.type (plugins pass null for anonymous users)
        $this->assertSame(AUTH_READ, auth_aclcheck('page', null, null));

        $this->login('boss', []);
        // @phpstan-ignore argument.type (plugins pass null for anonymous users)
        $this->assertSame(AUTH_ADMIN, auth_aclcheck('page', null, null));
    }

    public function testEventAfterTheCheck(): void
    {
        global $EVENT_HANDLER;
        $this->setRules(["*\t@ALL\t1"]);
        $EVENT_HANDLER->register_hook('AUTH_ACL_CHECK', 'AFTER', null, function (Event $event) {
            $this->assertSame(['id' => 'page', 'user' => 'jane', 'groups' => ['user']], $event->data);
            $this->assertSame(AUTH_READ, $event->result);
            $event->result = AUTH_DELETE;
        });

        $this->assertSame(AUTH_DELETE, auth_aclcheck('page', 'jane', ['user']));
    }

    public function testEventChangesTheQuestion(): void
    {
        global $EVENT_HANDLER;
        $this->setRules(["*\t@ALL\t1", "*\tbob\t8", "secret\tbob\t2"]);
        $EVENT_HANDLER->register_hook('AUTH_ACL_CHECK', 'BEFORE', null, function (Event $event) {
            $event->data = ['id' => 'secret', 'user' => 'bob', 'groups' => []];
        });

        $this->assertSame(AUTH_EDIT, auth_aclcheck('page', 'jane', ['user']));
    }

    public function testQuickCheckWithoutGroups(): void
    {
        global $conf;
        $this->setRules(["*\t@ALL\t1", "*\t@user\t8"]);
        $this->login('jane', ['user']);
        $this->assertSame(AUTH_UPLOAD, auth_quickaclcheck('page'));

        $GLOBALS['USERINFO'] = null;
        $this->assertSame(AUTH_READ, auth_quickaclcheck('page'));

        $conf['useacl'] = 0;
        $this->assertSame(AUTH_UPLOAD, auth_quickaclcheck('page'));
    }
}
