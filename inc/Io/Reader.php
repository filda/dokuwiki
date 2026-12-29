<?php

namespace dokuwiki\Io;

/**
 * Reads plain and compressed files
 *
 * The extensions .gz and .bz2 decide about the compression.
 */
class Reader
{
    /** 8192 seems to be the maximum buffersize of bzip2 */
    protected const CHUNK = 8192;

    /**
     * Returns content of $file as cleaned string.
     *
     * If you want to use the returned value in unserialize
     * be sure to set $clean to false!
     *
     * @return string|false the file contents, empty for a missing file or false on error
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function read(string $file, bool $clean = true): string|false
    {
        if (!file_exists($file)) {
            return '';
        }
        if (str_ends_with($file, '.gz')) {
            $content = DOKU_HAS_GZIP ? self::readGzip($file) : false;
        } elseif (str_ends_with($file, '.bz2')) {
            $content = DOKU_HAS_BZIP ? self::readBzip2($file) : false;
        } else {
            $content = file_get_contents($file);
        }
        return $content !== false && $clean ? cleanText($content) : $content;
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
     * @return string|false content or false on error
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function readGzip(string $file): string|false
    {
        $fh = @fopen($file, 'rb');
        if ($fh === false) {
            return false;
        }

        $content = '';
        $chunk = '';
        $context = null;
        while ($chunk !== '' || !feof($fh)) {
            if ($chunk === '') {
                $chunk = (string)fread($fh, self::CHUNK);
                if ($chunk === '') {
                    break;
                }
            }
            $context ??= inflate_init(ZLIB_ENCODING_GZIP);
            $before = $context ? inflate_get_read_len($context) : 0;
            $decoded = $context ? @inflate_add($context, $chunk) : false;
            if (!$context || $decoded === false) {
                fclose($fh);
                return false;
            }
            $content .= $decoded;
            if (inflate_get_status($context) === ZLIB_STREAM_END) {
                // the rest of the chunk belongs to the next stream
                $chunk = substr($chunk, inflate_get_read_len($context) - $before);
                $context = null;
            } else {
                $chunk = '';
            }
        }
        fclose($fh);
        return $content;
    }

    /**
     * Returns the content of a .bz2 compressed file as string
     *
     * @return string|false content or false on error
     *
     * @author marcel senf <marcel@rucksackreinigung.de>
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public static function readBzip2(string $file): string|false
    {
        $content = '';
        $ok = self::eachBzip2Chunk($file, static function (string $chunk) use (&$content): void {
            $content .= $chunk;
        });
        return $ok ? $content : false;
    }

    /**
     * Returns the lines of a file, with their line breaks
     *
     * @return string[]|false false on error
     */
    public static function readLines(string $file): array|false
    {
        if (str_ends_with($file, '.gz')) {
            return DOKU_HAS_GZIP ? gzfile($file) : false;
        }
        if (str_ends_with($file, '.bz2')) {
            return DOKU_HAS_BZIP ? self::readBzip2Lines($file) : false;
        }
        return file($file);
    }

    /**
     * Returns the lines of a .bz2 compressed file, with their line breaks
     *
     * @return string[]|false false on error
     */
    public static function readBzip2Lines(string $file): array|false
    {
        $content = self::readBzip2($file);
        return $content === false ? false : preg_split('/(?<=\n)/', $content, -1, PREG_SPLIT_NO_EMPTY);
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
     * @return ($backref is true ? list<string[]>|false : list<string>|false) matching lines or backref, false on error
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function grep(string $file, string $pattern, int $max = 0, bool $backref = false): array|false
    {
        $fh = @fopen($file, 'r');
        if (!$fh) {
            return false;
        }

        $matches = [];
        while (($line = fgets($fh)) !== false) {
            if (str_ends_with($line, "\n") && preg_match($pattern, $line, $match)) {
                $matches[] = $backref ? $match : $line;
                if (count($matches) === $max) {
                    break;
                }
            }
        }
        fclose($fh);
        return $matches;
    }

    /**
     * Get size of contents of a file, for a compressed file the uncompressed size
     * Warning: reading uncompressed size of content of bz-files requires uncompressing
     *
     * @author  Gerrit Uitslag <klapinklapin@gmail.com>
     */
    public static function getSize(string $file): int
    {
        if (!file_exists($file)) {
            return 0;
        }
        if (str_ends_with($file, '.gz')) {
            return self::getGzipSize($file);
        }
        if (str_ends_with($file, '.bz2')) {
            return DOKU_HAS_BZIP ? self::getBzip2Size($file) : 0;
        }
        return (int)filesize($file);
    }

    /**
     * The size is in the last four bytes
     */
    protected static function getGzipSize(string $file): int
    {
        $fh = @fopen($file, 'rb');
        if ($fh === false) {
            return 0;
        }
        fseek($fh, -4, SEEK_END);
        $bytes = (string)fread($fh, 4);
        fclose($fh);
        return strlen($bytes) === 4 ? (int)(unpack('Vsize', $bytes)['size'] ?? 0) : 0;
    }

    protected static function getBzip2Size(string $file): int
    {
        $size = 0;
        $ok = self::eachBzip2Chunk($file, static function (string $chunk) use (&$size): void {
            $size += strlen($chunk);
        });
        return $ok ? $size : 0;
    }

    /**
     * @param callable(string): void $callback gets the uncompressed content in parts
     * @return bool false on error
     */
    protected static function eachBzip2Chunk(string $file, callable $callback): bool
    {
        $bz = bzopen($file, 'r');
        if ($bz === false) {
            return false;
        }
        while (!feof($bz)) {
            $chunk = bzread($bz, self::CHUNK);
            if ($chunk === false || bzerrno($bz) !== 0) {
                bzclose($bz);
                return false;
            }
            $callback($chunk);
        }
        bzclose($bz);
        return true;
    }
}
