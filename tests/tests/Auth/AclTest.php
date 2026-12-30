<?php

namespace dokuwiki\test\Auth;

use dokuwiki\Auth\AclFile;
use dokuwiki\Auth\AclRules;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;

/**
 * Reading the ACL file and the permission that its rules give, without global variables
 */
class AclTest extends DokuWikiTest
{
    use MessageCollector;

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
    }

    /**
     * @param string[] $rules
     */
    private function rules(array $rules): AclRules
    {
        return new AclRules(new AuthRecordingPlugin(), $rules);
    }

    public function testFile(): void
    {
        $file = self::getTmpDir() . '/acl-test.php';
        file_put_contents($file, "# comment\n%USER%:*\t%USER%\t8\nteam:%GROUP%\t%GROUP%\t2\nincomplete\n0\n");
        $acl = new AclFile($file);

        $this->assertSame(
            ["jane:*\tjane\t8", "team:web\t@web\t2", "team:7\t@7\t2", "incomplete\t", "0\t"],
            $acl->getRules('jane', ['web', 7])
        );
        $this->assertSame(["incomplete\t", "0\t"], $acl->getRules(null, []));

        unlink($file);
        $this->assertSame([], $acl->getRules('jane', []));
    }

    public function testRulesOfTheNamespaceZero(): void
    {
        $rules = $this->rules(["*\t@ALL\t8", "0:*\t@ALL\t0", "a:0:*\t@ALL\t1"]);

        $this->assertSame(AUTH_NONE, $rules->getPermission('0:page', '', []));
        $this->assertSame(AUTH_NONE, $rules->getPermission('0:a:page', '', []));
        $this->assertSame(AUTH_READ, $rules->getPermission('a:0:page', '', []));
        $this->assertSame(AUTH_UPLOAD, $rules->getPermission('0', '', []));
    }

    public function testUserNamedZero(): void
    {
        $rules = $this->rules(["*\t@ALL\t1", "*\t0\t8"]);

        $this->assertSame(AUTH_UPLOAD, $rules->getPermission('page', '0', []));
        $this->assertSame(AUTH_READ, $rules->getPermission('page', '', []));
    }

    public function testIncompleteRules(): void
    {
        $rules = $this->rules([
            '',
            'page',
            "page\t@ALL",
            "page\t@ALL\t# 8",
            "page\t@A#LL\t8",
            "page\t@user\t#",
            "*\t@ALL\t2",
        ]);

        $this->assertSame(AUTH_EDIT, $rules->getPermission('page', 'jane', ['user', 'A']));
        $this->assertSame([], $this->messages);
    }

    public function testNoMatchingRule(): void
    {
        $this->assertSame(AUTH_NONE, $this->rules(["a\t@ALL\t8"])->getPermission('b', '', []));
        $this->assertCount(1, $this->messages);
    }
}
