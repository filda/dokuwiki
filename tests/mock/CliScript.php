<?php

namespace dokuwiki\test\mock;

use RuntimeException;

/**
 * Runs a script from bin/ in its own process against the test wiki
 */
class CliScript
{
    /** standard output and error output together */
    public readonly string $output;

    public readonly int $exitCode;

    /**
     * @param string $script path of the script
     * @param string $tmpDir temporary directory of the test wiki
     * @param list<string> $arguments
     * @param array<string, string> $env environment variables added for the script
     */
    public function __construct(string $script, string $tmpDir, array $arguments = [], array $env = [])
    {
        $output = tmpfile();
        if ($output === false) {
            throw new RuntimeException('could not create a temporary file');
        }
        $process = proc_open(
            [PHP_BINARY, '-d', 'auto_prepend_file=' . __DIR__ . '/cliScriptPrepend.php', $script, ...$arguments],
            [['pipe', 'r'], $output, $output],
            $pipes,
            null,
            ['DOKU_TEST_TMP' => $tmpDir] + $env + getenv()
        );
        if ($process === false) {
            throw new RuntimeException("could not run $script");
        }
        fclose($pipes[0]);
        $this->exitCode = proc_close($process);
        rewind($output);
        $this->output = (string)stream_get_contents($output);
        fclose($output);
    }
}
