<?php

namespace dokuwiki\Io;

use dokuwiki\Logger;

/**
 * Writes plain and compressed files
 */
class Writer
{
    /**
     * Internal function to save contents to a file.
     *
     * @param string $file filename path to file
     * @param string $content
     * @param bool $append
     * @return bool true on success, otherwise false
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function write($file, $content, $append)
    {
        global $conf;
        $mode = ($append) ? 'ab' : 'wb';
        $fileexists = file_exists($file);

        if (str_ends_with($file, '.gz')) {
            if (!DOKU_HAS_GZIP) return false;
            $fh = @gzopen($file, $mode . '9');
            if (!$fh) return false;
            gzwrite($fh, $content);
            gzclose($fh);
        } elseif (str_ends_with($file, '.bz2')) {
            if (!DOKU_HAS_BZIP) return false;
            if ($append) {
                $bzcontent = Reader::readBzip2($file);
                if ($bzcontent === false) return false;
                $content = $bzcontent . $content;
            }
            $fh = @bzopen($file, 'w');
            if (!$fh) return false;
            bzwrite($fh, $content);
            bzclose($fh);
        } else {
            $fh = @fopen($file, $mode);
            if (!$fh) return false;
            fwrite($fh, $content);
            fclose($fh);
        }

        if (!$fileexists && $conf['fperm']) {
            chmod($file, $conf['fperm']);
        }
        return true;
    }

    /**
     * Saves $content to $file.
     *
     * If the third parameter is set to true the given content
     * will be appended.
     *
     * Uses gzip if extension is .gz
     * and bz2 if extension is .bz2
     *
     * @param string $file filename path to file
     * @param string $content
     * @param bool $append
     * @return bool true on success, otherwise false
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function save($file, $content, $append = false)
    {
        Directories::createFor($file);
        Lock::acquire($file);
        if (!self::write($file, $content, $append)) {
            msg("Writing $file failed", -1);
            Lock::release($file);
            return false;
        }
        Lock::release($file);
        return true;
    }

    /**
     * Replace one or more occurrences of a line in a file.
     *
     * The default, when $maxlines is 0 is to delete all matching lines then append a single line.
     * A regex that matches any part of the line will remove the entire line in this mode.
     * Captures in $newline are not available.
     *
     * Otherwise each line is matched and replaced individually, up to the first $maxlines lines
     * or all lines if $maxlines is -1. If $regex is true then captures can be used in $newline.
     *
     * Be sure to include the trailing newline in $oldline when replacing entire lines.
     *
     * Uses gzip if extension is .gz
     * and bz2 if extension is .bz2
     *
     * @param string $file filename
     * @param string $oldline exact linematch to remove
     * @param string $newline new line to insert
     * @param bool $regex use regexp?
     * @param int $maxlines number of occurrences of the line to replace
     * @return bool true on success
     *
     * @author Steven Danz <steven-danz@kc.rr.com>
     * @author Christopher Smith <chris@jalakai.co.uk>
     * @author Patrick Brown <ptbrown@whoopdedo.org>
     */
    public static function replaceLines($file, $oldline, $newline, $regex = false, $maxlines = 0)
    {
        if ((string)$oldline === '') {
            Logger::error('io_replaceInFile() $oldline parameter cannot be empty');
            return false;
        }

        if (!file_exists($file)) return true;

        Lock::acquire($file);

        // load into array
        if (str_ends_with($file, '.gz')) {
            if (!DOKU_HAS_GZIP) return false;
            $lines = gzfile($file);
        } elseif (str_ends_with($file, '.bz2')) {
            if (!DOKU_HAS_BZIP) return false;
            $lines = Reader::readBzip2($file, true);
        } else {
            $lines = file($file);
        }

        // make non-regexes into regexes
        $pattern = $regex ? $oldline : '/^' . preg_quote($oldline, '/') . '$/';
        $replace = $regex ? $newline : addcslashes($newline, '\$');

        // remove matching lines
        if ($maxlines > 0) {
            $count = 0;
            $matched = 0;
            foreach ($lines as $i => $line) {
                if ($count >= $maxlines) break;
                // $matched will be set to 0|1 depending on whether pattern is matched and line replaced
                $lines[$i] = preg_replace($pattern, $replace, $line, -1, $matched);
                if ($matched) {
                    $count++;
                }
            }
        } elseif ($maxlines == 0) {
            $lines = preg_grep($pattern, $lines, PREG_GREP_INVERT);
            if ((string)$newline !== '') {
                $lines[] = $newline;
            }
        } else {
            $lines = preg_replace($pattern, $replace, $lines);
        }

        if (count($lines)) {
            if (!self::write($file, implode('', $lines), false)) {
                msg("Removing content from $file failed", -1);
                Lock::release($file);
                return false;
            }
        } else {
            @unlink($file);
        }

        Lock::release($file);
        return true;
    }

    /**
     * Delete lines that match $badline from $file.
     *
     * Be sure to include the trailing newline in $badline
     *
     * @param string $file filename
     * @param string $badline exact linematch to remove
     * @param bool $regex use regexp?
     * @return bool true on success
     *
     * @author Patrick Brown <ptbrown@whoopdedo.org>
     */
    public static function deleteLines($file, $badline, $regex = false)
    {
        return self::replaceLines($file, $badline, '', $regex, 0);
    }

    /**
     * Windows compatible rename
     *
     * rename() can not overwrite existing files on Windows
     * this function will use copy/unlink instead
     *
     * @param string $from
     * @param string $to
     * @return bool succes or fail
     */
    public static function rename($from, $to)
    {
        global $conf;
        if (!@rename($from, $to)) {
            if (@copy($from, $to)) {
                if ($conf['fperm']) {
                    chmod($to, $conf['fperm']);
                }
                @unlink($from);
                return true;
            }
            return false;
        }
        return true;
    }
}
