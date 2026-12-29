<?php

namespace dokuwiki\Debug;

/**
 * Shows variables and backtraces for debugging
 */
class Dump
{
    /**
     * print debug messages
     *
     * little function to print the content of a var
     *
     * @param string $msg
     * @param bool $hidden
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function show($msg, $hidden = false): void
    {
        if ($hidden) {
            echo "<!--\n";
            print_r($msg);
            echo "\n-->";
        } else {
            echo '<pre class="dbg">';
            echo hsc(print_r($msg, true));
            echo '</pre>';
        }
    }

    /**
     * Print a reversed, prettyprinted backtrace
     *
     * @param array $backtrace from debug_backtrace()
     *
     * @author Gary Owen <gary_owen@bigfoot.com>
     */
    public static function backtrace(array $backtrace): string
    {
        // Iterate backtrace
        $calls = [];
        $depth = count($backtrace) - 1;
        foreach ($backtrace as $i => $call) {
            if (isset($call['file'])) {
                $location = $call['file'] . ':' . ($call['line'] ?? '0');
            } else {
                $location = '[anonymous]';
            }
            if (isset($call['class'])) {
                $function = $call['class'] . $call['type'] . $call['function'];
            } else {
                $function = $call['function'];
            }

            $params = [];
            if (isset($call['args'])) {
                foreach ($call['args'] as $arg) {
                    if (is_object($arg)) {
                        $params[] = '[Object ' . $arg::class . ']';
                    } elseif (is_array($arg)) {
                        $params[] = '[Array]';
                    } elseif (is_null($arg)) {
                        $params[] = '[NULL]';
                    } else {
                        $params[] = '"' . $arg . '"';
                    }
                }
            }
            $params = implode(', ', $params);

            $calls[$depth - $i] = sprintf(
                '%s(%s) called at %s',
                $function,
                str_replace("\n", '\n', $params),
                $location
            );
        }
        ksort($calls);

        return implode("\n", $calls);
    }

    /**
     * Remove all data from an array where the key seems to point to sensitive data
     *
     * This is used to remove passwords, mail addresses and similar data from the
     * debug output
     *
     * @param array $data
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function guard(&$data): void
    {
        foreach ($data as $key => $value) {
            if (preg_match('/(notify|pass|auth|secret|ftp|userinfo|token|buid|mail|proxy)/i', $key)) {
                $data[$key] = '***';
                continue;
            }
            if (is_array($value)) self::guard($data[$key]);
        }
    }
}
