<?php

/**
 * Global functions in inc/confutils.php
 *
 * The details are tested with the classes in dokuwiki\Config.
 */
class ConfUtilsTest extends DokuWikiTest
{
    public function testNullArguments(): void
    {
        $this->assertSame([], linesToHash(null));
        $this->assertSame('', conf_decodeString(null));
        $this->assertFalse(useHeading(null));
    }

    public function testObfuscation(): void
    {
        $this->assertSame('secret', conf_decodeString(conf_encodeString('secret', 'base64')));
        $this->assertSame('secret', conf_encodeString('secret', null));
    }

    public function testRetrieveConfigWithFunctionNames(): void
    {
        $this->assertSame(getWordblocks(), retrieveConfig('wordblock', 'file', null, 'array_merge_with_removal'));
        $this->assertArrayHasKey('doku', retrieveConfig('interwiki', 'confToHash', [true]));
        $this->assertSame(jsonToArray(DOKU_CONF . 'manifest.json'), retrieveConfig('manifest', 'jsonToArray'));
    }

    public function testGetConfigFiles(): void
    {
        $this->assertContains(DOKU_CONF . 'local.php', getConfigFiles('main'));
    }

    public function testActionOk(): void
    {
        global $conf;
        $conf['disableactions'] = 'index';

        $this->assertFalse(actionOK('index'));
        $this->assertTrue(actionOK('show'));
    }
}
