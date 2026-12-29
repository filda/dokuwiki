<?php

namespace dokuwiki\test\Cli;

use DokuWikiTest;
use splitbrain\phpcli\CLI;

/**
 * Base for the tests of the command line tools
 */
abstract class CommandTestCase extends DokuWikiTest
{
    /**
     * Run the command with the given arguments
     *
     * @param callable(): CLI $create creates the command, php-cli reads the arguments in the constructor
     * @param list<string> $arguments
     * @return string what the command printed
     */
    protected function runCommand(callable $create, array $arguments = []): string
    {
        global $argv;
        $argv = ['command', '--no-colors', ...$arguments];

        $exceptionHandler = $this->currentExceptionHandler();
        ob_start();
        try {
            $create()->run();
        } finally {
            $output = (string)ob_get_clean();
            // plugins with a command line tool register one when created
            while ($this->currentExceptionHandler() !== $exceptionHandler) {
                restore_exception_handler();
            }
        }
        return $output;
    }

    private function currentExceptionHandler(): ?callable
    {
        $handler = set_exception_handler(null);
        restore_exception_handler();
        return $handler;
    }
}
