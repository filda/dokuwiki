<?php

namespace dokuwiki\Config;

use JsonException;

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
     * @param string[] $lines
     * @return string[]
     */
    public static function parseLines(array $lines, bool $lower = false): array
    {
        $conf = [];
        // remove BOM
        if (isset($lines[0]) && str_starts_with($lines[0], "\xef\xbb\xbf")) {
            $lines[0] = substr($lines[0], 3);
        }
        foreach ($lines as $line) {
            //ignore comments (except escaped ones)
            $line = (string)preg_replace('/(?<![&\\\\])#.*$/', '', $line);
            $line = trim(str_replace('\\#', '#', $line));
            if ($line === '') {
                continue;
            }
            [$key, $value] = [...(array)preg_split('/\s+/', $line, 2), ''];
            $conf[$lower ? strtolower((string)$key) : $key] = (string)$value;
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
     * @return string[] empty when the file cannot be read
     */
    public static function readHash(string $file, bool $lower = false): array
    {
        return self::parseLines(@file($file) ?: [], $lower);
    }

    /**
     * Read a json config file into an array
     *
     * @return mixed[]
     * @throws JsonException
     */
    public static function readJson(string $file): array
    {
        return (array)json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * array combination function to remove negated values (prefixed by !)
     *
     * @param string[] $current
     * @param string[] $new
     *
     * @return string[] the combined array, numeric keys reset
     */
    public static function mergeWithRemoval(array $current, array $new): array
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
