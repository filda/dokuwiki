<?php

namespace dokuwiki\Io;

use dokuwiki\Logger;

/**
 * Writes plain and compressed files
 *
 * The extensions .gz and .bz2 decide about the compression.
 */
class Writer
{
    /**
     * @param int $mode permissions of created files, 0 for the default of the system
     */
    public function __construct(
        protected readonly Directories $directories,
        protected readonly Lock $lock,
        protected readonly int $mode = 0
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;
        return new self(Directories::fromConfig(), Lock::fromConfig(), (int)$conf['fperm']);
    }

    /**
     * Saves $content to $file.
     *
     * Creates the directory of the file and locks the file while it is written.
     *
     * @param bool $append add the content to the end of the file
     * @return bool true on success, otherwise false
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public function save(string $file, string $content, bool $append = false): bool
    {
        $this->directories->createFor($file);
        $this->lock->acquire($file);
        $ok = $this->write($file, $content, $append);
        if (!$ok) {
            msg("Writing $file failed", -1);
        }
        $this->lock->release($file);
        return $ok;
    }

    /**
     * Save contents to a file without a lock
     *
     * @return bool true on success, otherwise false
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     */
    public function write(string $file, string $content, bool $append = false): bool
    {
        $isNew = !file_exists($file);

        if (str_ends_with($file, '.gz')) {
            $ok = DOKU_HAS_GZIP && $this->writeGzip($file, $content, $append);
        } elseif (str_ends_with($file, '.bz2')) {
            $ok = DOKU_HAS_BZIP && $this->writeBzip2($file, $content, $append);
        } else {
            $ok = $this->writePlain($file, $content, $append);
        }

        if ($ok && $isNew && $this->mode) {
            chmod($file, $this->mode);
        }
        return $ok;
    }

    protected function writePlain(string $file, string $content, bool $append): bool
    {
        $fh = @fopen($file, $append ? 'ab' : 'wb');
        if (!$fh) {
            return false;
        }
        fwrite($fh, $content);
        fclose($fh);
        return true;
    }

    protected function writeGzip(string $file, string $content, bool $append): bool
    {
        $fh = @gzopen($file, $append ? 'ab9' : 'wb9');
        if (!$fh) {
            return false;
        }
        gzwrite($fh, $content);
        gzclose($fh);
        return true;
    }

    protected function writeBzip2(string $file, string $content, bool $append): bool
    {
        if ($append) {
            $old = Reader::readBzip2($file);
            if ($old === false) {
                return false;
            }
            $content = $old . $content;
        }
        $bz = @bzopen($file, 'w');
        if (!$bz) {
            return false;
        }
        bzwrite($bz, $content);
        bzclose($bz);
        return true;
    }

    /**
     * Replace one or more occurrences of a line in a file.
     *
     * The default, when $maxLines is 0 is to delete all matching lines then append a single line.
     * A regex that matches any part of the line will remove the entire line in this mode.
     * Captures in $newLine are not available.
     *
     * Otherwise each line is matched and replaced individually, up to the first $maxLines lines
     * or all lines if $maxLines is -1. If $regex is true then captures can be used in $newLine.
     *
     * Be sure to include the trailing newline in $oldLine when replacing entire lines.
     *
     * @param string $file filename
     * @param string $oldLine exact linematch to remove
     * @param string $newLine new line to insert
     * @param bool $regex use regexp?
     * @param int $maxLines number of occurrences of the line to replace
     * @return bool true on success
     *
     * @author Steven Danz <steven-danz@kc.rr.com>
     * @author Christopher Smith <chris@jalakai.co.uk>
     * @author Patrick Brown <ptbrown@whoopdedo.org>
     */
    public function replaceLines(
        string $file,
        string $oldLine,
        string $newLine,
        bool $regex = false,
        int $maxLines = 0
    ): bool {
        if ($oldLine === '') {
            Logger::error('io_replaceInFile() $oldline parameter cannot be empty');
            return false;
        }
        if (!file_exists($file)) {
            return true;
        }

        // make non-regexes into regexes
        $pattern = $regex ? $oldLine : '/^' . preg_quote($oldLine, '/') . '$/';
        $replacement = $regex ? $newLine : addcslashes($newLine, '\$');

        $this->lock->acquire($file);
        $lines = Reader::readLines($file);
        if ($lines !== false) {
            $lines = $maxLines === 0
                ? $this->removeMatches($lines, $pattern, $newLine)
                : $this->replaceMatches($lines, $pattern, $replacement, $maxLines);
        }
        $ok = $lines !== false && $this->writeLines($file, $lines);
        $this->lock->release($file);
        return $ok;
    }

    /**
     * @param string[] $lines
     * @param string $newLine added to the end
     * @return string[]|false false for a broken pattern
     */
    protected function removeMatches(array $lines, string $pattern, string $newLine): array|false
    {
        $lines = preg_grep($pattern, $lines, PREG_GREP_INVERT);
        if ($lines !== false && $newLine !== '') {
            $lines[] = $newLine;
        }
        return $lines;
    }

    /**
     * @param string[] $lines
     * @param int $max how many lines to replace, negative for all
     * @return string[]
     */
    protected function replaceMatches(array $lines, string $pattern, string $replacement, int $max): array
    {
        $count = 0;
        foreach ($lines as $i => $line) {
            if ($count === $max) {
                break;
            }
            $lines[$i] = (string)preg_replace($pattern, $replacement, $line, -1, $matches);
            if ($matches) {
                $count++;
            }
        }
        return $lines;
    }

    /**
     * Write the remaining lines, a file without lines is deleted
     *
     * @param string[] $lines
     */
    protected function writeLines(string $file, array $lines): bool
    {
        if ($lines === []) {
            @unlink($file);
            return true;
        }
        if (!$this->write($file, implode('', $lines))) {
            msg("Removing content from $file failed", -1);
            return false;
        }
        return true;
    }

    /**
     * Windows compatible rename
     *
     * rename() can not overwrite existing files on Windows
     * this function will use copy/unlink instead
     *
     * @return bool succes or fail
     */
    public function rename(string $from, string $to): bool
    {
        if (@rename($from, $to)) {
            return true;
        }
        if (!@copy($from, $to)) {
            return false;
        }
        if ($this->mode) {
            chmod($to, $this->mode);
        }
        @unlink($from);
        return true;
    }
}
