<?php

namespace dokuwiki\Config;

/**
 * Reads the formats of the config files
 */
class ConfigReader
{
    /**
     * Builds a hash from an array of lines
     *
     * If $lower is set to true all hash keys are converted to
     * lower case.
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Gina Haeussge <gina@foosel.net>
     *
     * @param array $lines
     * @param bool $lower
     *
     * @return array
     */
    public static function parseLines($lines, $lower = false)
    {
        $conf = [];
        // remove BOM
        if (isset($lines[0]) && str_starts_with($lines[0], pack('CCC', 0xef, 0xbb, 0xbf)))
            $lines[0] = substr($lines[0], 3);
        foreach ($lines as $line) {
            //ignore comments (except escaped ones)
            $line = preg_replace('/(?<![&\\\\])#.*$/', '', $line);
            $line = str_replace('\\#', '#', $line);
            $line = trim($line);
            if ($line === '') continue;
            $line = preg_split('/\s+/', $line, 2);
            $line = array_pad($line, 2, '');
            // Build the associative array
            if ($lower) {
                $conf[strtolower($line[0])] = $line[1];
            } else {
                $conf[$line[0]] = $line[1];
            }
        }

        return $conf;
    }

    /**
     * Builds a hash from a configfile
     *
     * If $lower is set to true all hash keys are converted to
     * lower case.
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Gina Haeussge <gina@foosel.net>
     *
     * @param string $file
     * @param bool $lower
     *
     * @return array
     */
    public static function readHash($file, $lower = false)
    {
        $conf = [];
        $lines = @file($file);
        if (!$lines) return $conf;

        return self::parseLines($lines, $lower);
    }

    /**
     * Read a json config file into an array
     *
     * @param string $file
     * @return array
     * @throws JsonException
     */
    public static function readJson($file)
    {
        $json = file_get_contents($file);

        $conf = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if ($conf === null) {
            return [];
        }

        return $conf;
    }

    /**
     * array combination function to remove negated values (prefixed by !)
     *
     * @param  array $current
     * @param  array $new
     *
     * @return array the combined array, numeric keys reset
     */
    public static function mergeWithRemoval($current, $new)
    {
        foreach ($new as $val) {
            if (str_starts_with($val, DOKU_CONF_NEGATION)) {
                $idx = array_search(trim(substr($val, 1)), $current);
                if ($idx !== false) {
                    unset($current[$idx]);
                }
            } else {
                $current[] = trim($val);
            }
        }

        return array_slice($current, 0);
    }
}
