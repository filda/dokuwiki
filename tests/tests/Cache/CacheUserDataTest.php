<?php

namespace dokuwiki\test\Cache;

use dokuwiki\Cache\CacheUserData;
use dokuwiki\test\mock\AuthUserDataPlugin;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the cache file of the user data
 */
class CacheUserDataTest extends \DokuWikiTest
{
    /** @var AuthUserDataPlugin the auth plugin for the tests */
    protected $auth;

    /** @var array an entry of a known user */
    protected $known = ['data' => ['name' => 'Andi'], 'hasGroups' => false];

    /** @var array an entry of an unknown user */
    protected $unknown = ['data' => false, 'hasGroups' => true];

    /** @inheritdoc */
    public function setUp(): void
    {
        global $conf;
        parent::setUp();

        $this->auth = new AuthUserDataPlugin();
        $conf['auth_security_timeout'] = 900;

        foreach (glob($conf['cachedir'] . '/*/*.userdata') as $file) {
            unlink($file);
        }

        // cache files must be newer than the config files
        foreach (getConfigFiles('main') as $file) {
            if (file_exists($file)) touch($file, time() - 86400);
        }
    }

    public function testStoreAndRetrieve(): void
    {
        $cache = new CacheUserData($this->auth, 'andi');
        $this->assertFalse($cache->useCache());
        $this->assertTrue($cache->storeCache($this->known));

        $cache = new CacheUserData($this->auth, 'andi');
        $this->assertTrue($cache->useCache());
        $this->assertSame($this->known, $cache->retrieveCache());
    }

    public function testFileNameDependsOnPluginAndLogin(): void
    {
        $other = new AuthUserDataPlugin();
        $other->pluginName = 'other';

        $file = (new CacheUserData($this->auth, 'andi'))->cache;
        $this->assertSame(getCacheName('userdata:andi', '.userdata'), $file);
        $this->assertNotSame($file, (new CacheUserData($other, 'andi'))->cache);
        $this->assertNotSame($file, (new CacheUserData($this->auth, 'bob'))->cache);
    }

    /**
     * Cases for the age limit of an entry
     *
     * @return array[] known user, auth_security_timeout, age of the entry in seconds, expected validity
     */
    public static function provideAges(): array
    {
        return [
            'known user before timeout' => [true, 900, 890, true],
            'known user after timeout' => [true, 900, 910, false],
            'unknown user before limit' => [false, 900, 50, true],
            'unknown user after limit' => [false, 900, 70, false],
            'unknown user after short timeout' => [false, 30, 40, false],
        ];
    }

    #[DataProvider('provideAges')]
    public function testAge(bool $known, int $timeout, int $age, bool $expected): void
    {
        global $conf;
        $conf['auth_security_timeout'] = $timeout;

        $cache = new CacheUserData($this->auth, 'andi');
        $cache->storeCache($known ? $this->known : $this->unknown);
        touch($cache->cache, time() - $age);

        $this->assertSame($expected, $cache->useCache());
    }

    public function testPurgeParameter(): void
    {
        global $INPUT;

        $cache = new CacheUserData($this->auth, 'andi');
        $cache->storeCache($this->known);

        $INPUT->set('purge', 1);
        $this->assertFalse($cache->useCache());
        $INPUT->remove('purge');
    }

    public function testCorruptFile(): void
    {
        $cache = new CacheUserData($this->auth, 'andi');
        $cache->storeCache($this->known);
        file_put_contents($cache->cache, 'invalid');

        $this->assertFalse($cache->useCache());
        $this->assertNull($cache->retrieveCache());
    }

    public function testChangedConfig(): void
    {
        $cache = new CacheUserData($this->auth, 'andi');
        $cache->storeCache($this->known);
        touch($cache->cache, time() - 10);
        touch(DOKU_CONF . 'local.php');

        $this->assertFalse($cache->useCache());
    }

    public function testNoCacheWithoutTimeout(): void
    {
        global $conf;
        $conf['auth_security_timeout'] = 0;

        $cache = new CacheUserData($this->auth, 'andi');
        $this->assertFalse($cache->storeCache($this->known));
        $this->assertFileDoesNotExist($cache->cache);
        $this->assertFalse($cache->useCache());
    }

    public function testNoCacheWhenAuthPluginForbidsIt(): void
    {
        (new CacheUserData($this->auth, 'andi'))->storeCache($this->known);
        $this->auth->useCache = false;

        $cache = new CacheUserData($this->auth, 'andi');
        $this->assertFalse($cache->useCache());
        $this->assertFalse($cache->storeCache($this->known));
    }

    public function testInvalidUtf8IsNotStored(): void
    {
        $cache = new CacheUserData($this->auth, 'andi');
        $this->assertFalse($cache->storeCache(['data' => ['name' => "J\xfcrgen"], 'hasGroups' => false]));
        $this->assertFileDoesNotExist($cache->cache);
    }
}
