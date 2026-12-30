<?php

namespace dokuwiki\test\Session;

use dokuwiki\Session;

/**
 * Tests for dokuwiki\Session
 */
class SessionTest extends \DokuWikiTest
{
    /** @inheritdoc */
    public function setUp(): void
    {
        parent::setUp();
        Session::getInstance()->open();
        Session::getInstance()->set('test', null);
        Session::getInstance()->set('plugin', null);
    }

    public function testGetInstance(): void
    {
        $this->assertSame(Session::getInstance(), Session::getInstance());
    }

    public function testSetAndGet(): void
    {
        $session = Session::getInstance();

        $this->assertNull($session->get('test'));
        $this->assertSame('default', $session->get('test', 'default'));

        $session->set('test', ['a' => 1]);
        $this->assertSame(['a' => 1], $session->get('test', 'default'));
        $this->assertSame(['a' => 1], $_SESSION[DOKU_COOKIE]['test']);
    }

    public function testHas(): void
    {
        $session = Session::getInstance();

        $this->assertFalse($session->has('test'));
        $session->set('test', false);
        $this->assertTrue($session->has('test'));
    }

    public function testSetNullRemovesKey(): void
    {
        $session = Session::getInstance();

        $session->set('test', 'value');
        $session->set('test', null);
        $this->assertFalse($session->has('test'));
        $this->assertArrayNotHasKey('test', $_SESSION[DOKU_COOKIE] ?? []);
    }

    public function testForPlugin(): void
    {
        $session = Session::getInstance();
        $foo = $session->forPlugin('foo');
        $bar = $session->forPlugin('bar');

        $this->assertFalse($foo->has('key'));
        $this->assertSame('default', $foo->get('key', 'default'));

        $foo->set('key', 'foo value');
        $foo->set('other', 'other value');
        $bar->set('key', 'bar value');
        $this->assertTrue($foo->has('key'));
        $this->assertSame('foo value', $foo->get('key'));
        $this->assertSame('bar value', $bar->get('key'));
        $this->assertSame(
            ['foo' => ['key' => 'foo value', 'other' => 'other value'], 'bar' => ['key' => 'bar value']],
            $session->get('plugin')
        );

        $foo->set('key', null);
        $this->assertSame(
            ['foo' => ['other' => 'other value'], 'bar' => ['key' => 'bar value']],
            $session->get('plugin')
        );
    }

    public function testSetNullRemovesEmptyParents(): void
    {
        $session = Session::getInstance();
        $foo = $session->forPlugin('foo');
        $bar = $session->forPlugin('bar');
        $foo->set('key', 1);
        $bar->set('key', 1);

        $foo->set('key', null);
        $this->assertSame(['bar' => ['key' => 1]], $session->get('plugin'));

        $bar->set('missing', null);
        $this->assertSame(['bar' => ['key' => 1]], $session->get('plugin'));

        $bar->set('key', null);
        $this->assertFalse($session->has('plugin'));

        $_SESSION = [];
        $session->set('test', 1);
        $session->set('test', null);
        $this->assertSame([], $_SESSION);
    }

    public function testForPluginSharesSessionState(): void
    {
        $session = Session::getInstance();
        $foo = $session->forPlugin('foo');

        $this->assertSame($session->id(), $foo->id());
        $foo->regenerate();
        $this->assertSame($session->id(), $foo->id());
        $this->assertSame($foo->id(), $foo->forPlugin('bar')->id());

        $foo->set('key', 1);
        $this->assertSame($session->getWrittenEntries(), $foo->getWrittenEntries());
    }

    public function testPluginGetSession(): void
    {
        $plugin = plugin_load('admin', 'usermanager');
        $this->assertNotNull($plugin);
        $plugin->getSession()->set('key', 'value');

        $this->assertSame('value', Session::getInstance()->forPlugin('usermanager')->get('key'));
    }

    public function testSessionSetup(): void
    {
        $this->assertSame('DokuWiki', session_name());

        $params = session_get_cookie_params();
        $this->assertSame(0, $params['lifetime']);
        $this->assertSame(DOKU_REL, $params['path']);
        $this->assertSame('', $params['domain']);
        $this->assertTrue($params['httponly']);
        $this->assertSame('Lax', $params['samesite']);
    }

    public function testOpen(): void
    {
        if (defined('NOSESSION')) $this->markTestSkipped('NOSESSION is defined, there is no PHP session');

        $session = Session::getInstance();

        $this->assertFalse($session->open());
        $session->close();
        $this->assertTrue($session->open());
        $this->assertFalse($session->open());
    }

    public function testId(): void
    {
        $session = Session::getInstance();

        $id = $session->id();
        $this->assertNotSame('', $id);
        $this->assertSame($id, $session->id());
    }

    public function testRegenerate(): void
    {
        if (defined('NOSESSION')) $this->markTestSkipped('NOSESSION is defined, there is no PHP session');

        $session = Session::getInstance();

        $id = $session->id();
        $session->set('test', 'value');
        $session->regenerate();
        $this->assertNotSame($id, $session->id());
        $this->assertSame('value', $session->get('test'));
    }

    public function testGetWrittenEntries(): void
    {
        $session = Session::getInstance();
        $session->set('test', 1);
        $session->forPlugin('foo')->set('key', 1);
        $session->forPlugin('foo')->set('other', 2);
        $session->forPlugin('bar')->set('key', 1);
        $session->forPlugin('bar')->set('key', null);

        $written = $session->getWrittenEntries();
        $this->assertSame(1, $written['$_SESSION[DOKU_COOKIE][\'test\']']);
        $this->assertSame(
            ['key' => 1, 'other' => 2],
            $written['$_SESSION[DOKU_COOKIE][\'plugin\'][\'foo\']']
        );
        $this->assertNull($written['$_SESSION[DOKU_COOKIE][\'plugin\'][\'bar\']']);

        $session->set('test', null);
        $this->assertNull($session->getWrittenEntries()['$_SESSION[DOKU_COOKIE][\'test\']']);
    }
}
