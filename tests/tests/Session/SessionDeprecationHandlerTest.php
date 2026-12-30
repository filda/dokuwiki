<?php

namespace dokuwiki\test\Session;

use dokuwiki\Debug\SessionDeprecationHandler;
use dokuwiki\Logger;
use dokuwiki\Session;

/**
 * Tests for dokuwiki\Debug\SessionDeprecationHandler
 */
class SessionDeprecationHandlerTest extends \DokuWikiTest
{
    /** @var SessionDeprecationHandler */
    protected $handler;

    /** @inheritdoc */
    public function setUp(): void
    {
        parent::setUp();
        Session::getInstance()->open();
        $this->handler = new SessionDeprecationHandler();
        $this->setInaccessibleProperty($this->handler, 'stored', session_encode());
        $logfile = Logger::getInstance(Logger::LOG_DEPRECATED)->getLogfile();
        if (file_exists($logfile)) unlink($logfile);
    }

    public function testDirectWriteIsLogged(): void
    {
        $_SESSION['direct'] = 'value';
        $_SESSION[DOKU_COOKIE]['direct'] = 'value';
        $_SESSION[DOKU_COOKIE]['plugin']['example']['direct'] = 'value';

        $this->expectLogMessage("A direct write to \$_SESSION['direct']", Logger::LOG_DEPRECATED);
        $this->expectLogMessage("A direct write to \$_SESSION[DOKU_COOKIE]['direct']", Logger::LOG_DEPRECATED);
        $this->expectLogMessage(
            "A direct write to \$_SESSION[DOKU_COOKIE]['plugin']['example']",
            Logger::LOG_DEPRECATED
        );
        $this->callInaccessibleMethod($this->handler, 'checkDirectChanges', []);

        $log = (string)file_get_contents(Logger::getInstance(Logger::LOG_DEPRECATED)->getLogfile());
        $this->assertSame(3, substr_count($log, 'A direct write to'));
    }

    public function testWriteWithSessionClassIsNotLogged(): void
    {
        Session::getInstance()->set('test', 'value');
        Session::getInstance()->forPlugin('example')->set('test', 'value');

        $this->callInaccessibleMethod($this->handler, 'checkDirectChanges', []);

        $this->assertFileDoesNotExist(Logger::getInstance(Logger::LOG_DEPRECATED)->getLogfile());
    }

    public function testDirectChangeAfterSessionClassWriteIsLogged(): void
    {
        Session::getInstance()->set('test', 'value');
        $_SESSION[DOKU_COOKIE]['test'] = 'changed';

        $this->expectLogMessage("A direct write to \$_SESSION[DOKU_COOKIE]['test']", Logger::LOG_DEPRECATED);
        $this->callInaccessibleMethod($this->handler, 'checkDirectChanges', []);

        $log = (string)file_get_contents(Logger::getInstance(Logger::LOG_DEPRECATED)->getLogfile());
        $this->assertSame(1, substr_count($log, 'A direct write to'));
    }
}
