<?php

namespace dokuwiki\test\mock;

/**
 * Use it in a subclass of a command line tool to record the log messages instead of printing them
 */
trait CliLogRecorder
{
    /** @var list<array{string, string}> level and message */
    public array $log = [];

    /**
     * @param string $level
     * @param string $message
     * @param array<string, mixed> $context
     */
    protected function logMessage($level, $message, array $context = []): void
    {
        if ($this->isLogLevelEnabled($level)) {
            $this->log[] = [$level, $this->interpolate($message, $context)];
        }
    }
}
