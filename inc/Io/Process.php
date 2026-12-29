<?php

namespace dokuwiki\Io;

/**
 * Runs external commands
 */
class Process
{
    /**
     * Runs an external command with input and output pipes.
     * Returns the exit code from the process.
     *
     * @param string $input input pipe
     * @param string|false|null $output output pipe
     * @return int exit code from process
     *
     * @author Tom N Harris <tnharris@whoopdedo.org>
     */
    public static function run(string $command, string $input, mixed &$output): int
    {
        $descspec = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];
        $ph = proc_open($command, $descspec, $pipes);
        if (!$ph) {
            return -1;
        }
        fclose($pipes[2]); // ignore stderr
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        return proc_close($ph);
    }
}
