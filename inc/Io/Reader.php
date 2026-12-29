<?php

namespace dokuwiki\Io;

/**
 * Reads plain and compressed files
 */
class Reader
{
    /**
     * Returns content of $file as cleaned string.
     *
     * Uses gzip if extension is .gz
     *
     * If you want to use the returned value in unserialize
     * be sure to set $clean to false!
     *
     *
     * @param string $file filename
     * @param bool $clean
     * @return string|bool the file contents or false on error
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function read($file, $clean = true)
    {
        $ret = '';
        if (file_exists($file)) {
            if (str_ends_with($file, '.gz')) {
                if (!DOKU_HAS_GZIP) return false;
                $ret = self::readGzip($file);
                if ($ret === false) return false;
            } elseif (str_ends_with($file, '.bz2')) {
                if (!DOKU_HAS_BZIP) return false;
                $ret = self::readBzip2($file);
            } else {
                $ret = file_get_contents($file);
            }
        }
        if ($ret === null) return false;
        if ($ret !== false && $clean) {
            return cleanText($ret);
        }
        return $ret;
    }

    /**
     * Returns the content of a .gz compressed file as string
     *
     * This reads the file in chunks and decompresses using inflate_* functions
     * rather than gzfile(). This is necessary because PHP's zlib stream wrapper
     * has a bug (php/php-src#21376) in PHP 8.5.3+ where gzfile() fails to detect
     * corrupt gzip data and returns garbage instead of an error.
     *
     * Handles concatenated gzip streams as created by gzopen() in append mode.
     *
     * @param string $file filename
     * @return string|false content or false on error
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function readGzip($file)
    {
        $fh = @fopen($file, 'rb');
        if ($fh === false) return false;

        $ret = '';
        $leftover = '';
        while ($leftover !== '' || !feof($fh)) {
            $ctx = inflate_init(ZLIB_ENCODING_GZIP);

            // decompress one gzip stream
            while (true) {
                if ($leftover !== '') {
                    $chunk = $leftover;
                    $leftover = '';
                } else {
                    $chunk = fread($fh, 8192);
                    if ($chunk === '' || $chunk === false) break;
                }
                $readBefore = inflate_get_read_len($ctx);
                $decoded = @inflate_add($ctx, $chunk);
                if ($decoded === false) {
                    fclose($fh);
                    return false;
                }
                $ret .= $decoded;
                if (inflate_get_status($ctx) === ZLIB_STREAM_END) {
                    $consumed = inflate_get_read_len($ctx) - $readBefore;
                    $leftover = substr($chunk, $consumed);
                    break;
                }
            }
        }
        fclose($fh);
        return $ret;
    }

    /**
     * Returns the content of a .bz2 compressed file as string
     *
     * @param string $file filename
     * @param bool $array return array of lines
     * @return string|array|bool content or false on error
     *
     * @author marcel senf <marcel@rucksackreinigung.de>
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function readBzip2($file, $array = false)
    {
        $bz = bzopen($file, "r");
        if ($bz === false) return false;

        if ($array) {
            $lines = [];
        }
        $str = '';
        while (!feof($bz)) {
            //8192 seems to be the maximum buffersize?
            $buffer = bzread($bz, 8192);
            if (($buffer === false) || (bzerrno($bz) !== 0)) {
                return false;
            }
            $str .= $buffer;
            if ($array) {
                $pos = strpos($str, "\n");
                while ($pos !== false) {
                    $lines[] = substr($str, 0, $pos + 1);
                    $str = substr($str, $pos + 1);
                    $pos = strpos($str, "\n");
                }
            }
        }
        bzclose($bz);
        if ($array) {
            if ($str !== '') {
                $lines[] = $str;
            }
            return $lines;
        }
        return $str;
    }

    /**
     * Search a file for matching lines
     *
     * This is probably not faster than file()+preg_grep() but less
     * memory intensive because not the whole file needs to be loaded
     * at once.
     *
     * @param string $file The file to search
     * @param string $pattern PCRE pattern
     * @param int $max How many lines to return (0 for all)
     * @param bool $backref When true returns array with backreferences instead of lines
     * @return array matching lines or backref, false on error
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function grep($file, $pattern, $max = 0, $backref = false)
    {
        $fh = @fopen($file, 'r');
        if (!$fh) return false;
        $matches = [];

        $cnt = 0;
        $line = '';
        while (!feof($fh)) {
            $line .= fgets($fh, 4096);  // read full line
            if (!str_ends_with($line, "\n")) continue;

            // check if line matches
            if (preg_match($pattern, $line, $match)) {
                if ($backref) {
                    $matches[] = $match;
                } else {
                    $matches[] = $line;
                }
                $cnt++;
            }
            if ($max && $max == $cnt) break;
            $line = '';
        }
        fclose($fh);
        return $matches;
    }

    /**
     * Get size of contents of a file, for a compressed file the uncompressed size
     * Warning: reading uncompressed size of content of bz-files requires uncompressing
     *
     * @param string $file filename path to file
     * @return int size of file
     *
     * @author  Gerrit Uitslag <klapinklapin@gmail.com>
     */
    public static function getSize($file)
    {
        if (!file_exists($file)) return 0;

        if (str_ends_with($file, '.gz')) {
            $fp = @fopen($file, "rb");
            if ($fp === false) return 0;
            fseek($fp, -4, SEEK_END);
            $buffer = fread($fp, 4);
            fclose($fp);
            $array = unpack("V", $buffer);
            $uncompressedsize = end($array);
        } elseif (str_ends_with($file, '.bz2')) {
            if (!DOKU_HAS_BZIP) return 0;
            $bz = bzopen($file, "r");
            if ($bz === false) return 0;
            $uncompressedsize = 0;
            while (!feof($bz)) {
                //8192 seems to be the maximum buffersize?
                $buffer = bzread($bz, 8192);
                if (($buffer === false) || (bzerrno($bz) !== 0)) {
                    return 0;
                }
                $uncompressedsize += strlen($buffer);
            }
        } else {
            $uncompressedsize = filesize($file);
        }

        return $uncompressedsize;
    }
}
