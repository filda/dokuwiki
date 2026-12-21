<?php

namespace dokuwiki\test\Extension;

use dokuwiki\Extension\Event;

class EventTest extends \DokuWikiTest
{
    static public function staticFunc(&$data)
    {
        $data['test'] = strtoupper($data['test']);
    }

    public function dynamicFunc(&$data)
    {
        $data['test'] = strtoupper($data['test']);
    }

    public function testGlobal()
    {
        $data = 'test';
        $result = Event::createAndTrigger('TESTTRIGGER', $data, 'strtoupper');
        $this->assertEquals('TEST', $result);
    }

    public function testDynamic()
    {
        $data = ['test' => 'test'];
        Event::createAndTrigger('TESTTRIGGER', $data, [$this, 'dynamicFunc']);
        $this->assertEquals(['test' => 'TEST'], $data);
    }

    public function testStatic()
    {
        $data = ['test' => 'test'];
        Event::createAndTrigger('TESTTRIGGER', $data, self::class . '::staticFunc');
        $this->assertEquals(['test' => 'TEST'], $data);

        $data = ['test' => 'test'];
        Event::createAndTrigger('TESTTRIGGER', $data, [self::class, 'staticFunc']);
        $this->assertEquals(['test' => 'TEST'], $data);
    }

    public function testHasHandlerForEvent(): void
    {
        global $EVENT_HANDLER;
        $EVENT_HANDLER->register_hook('DWTEST_AFTER_ONLY', 'AFTER', null, static function () {
        });

        $this->assertTrue($EVENT_HANDLER->hasHandlerForEvent('DWTEST_AFTER_ONLY'));
        $this->assertTrue($EVENT_HANDLER->hasHandlerForEvent('DWTEST_AFTER_ONLY', 'AFTER'));
        $this->assertFalse($EVENT_HANDLER->hasHandlerForEvent('DWTEST_AFTER_ONLY', 'BEFORE'));
        $this->assertFalse($EVENT_HANDLER->hasHandlerForEvent('DWTEST_NOTHING'));
    }
}
