<?php

/**
 * File IO functions
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Io\Directories;
use dokuwiki\Io\Download;
use dokuwiki\Io\Lock;
use dokuwiki\Io\Namespaces;
use dokuwiki\Io\Pages;
use dokuwiki\Io\Process;
use dokuwiki\Io\Reader;
use dokuwiki\Io\Writer;

/**
 * Removes empty directories
 *
 * Sends IO_NAMESPACE_DELETED events for 'pages' and 'media' namespaces.
 * Event data:
 * $data[0]    ns: The colon separated namespace path minus the trailing page name.
 * $data[1]    ns_type: 'pages' or 'media' namespace tree.
 *
 * @param string $id - a pageid, the namespace of that id will be tried to deleted
 * @param string $basedir - the config name of the type to delete (datadir or mediadir usally)
 * @return bool - true if at least one namespace was deleted
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
function io_sweepNS($id, $basedir = 'datadir')
{
    global $conf;
    $types = ['datadir' => 'pages', 'mediadir' => 'media'];
    return Namespaces::fromConfig()->sweep((string)$id, $conf[$basedir], $types[$basedir] ?? null);
}

/**
 * Used to read in a DokuWiki page from file, and send IO_WIKIPAGE_READ events.
 *
 * Generates the action event which delegates to io_readFile().
 * Action plugins are allowed to modify the page content in transit.
 * The file path should not be changed.
 *
 * Event data:
 * $data[0]    The raw arguments for io_readFile as an array.
 * $data[1]    ns: The colon separated namespace path minus the trailing page name. (false if root ns)
 * $data[2]    page_name: The wiki page name.
 * $data[3]    rev: The page revision, false for current wiki pages.
 *
 * @param string $file filename
 * @param string $id page id
 * @param bool|int|string $rev revision timestamp
 * @return string
 *
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
function io_readWikiPage($file, $id, $rev = false)
{
    return Pages::fromConfig()->read((string)$file, (string)$id, $rev ?: false);
}

/**
 * Callback adapter for io_readFile().
 *
 * @param array $data event data
 * @return string
 *
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
function _io_readWikiPage_action($data)
{
    return Pages::fromConfig()->readAction($data);
}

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
function io_readFile($file, $clean = true)
{
    return Reader::read((string)$file, (bool)$clean);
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
function gzfile_get_contents($file)
{
    return Reader::readGzip((string)$file);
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
function bzfile($file, $array = false)
{
    return $array ? Reader::readBzip2Lines((string)$file) : Reader::readBzip2((string)$file);
}

/**
 * Used to write out a DokuWiki page to file, and send IO_WIKIPAGE_WRITE events.
 *
 * This generates an action event and delegates to io_saveFile().
 * Action plugins are allowed to modify the page content in transit.
 * The file path should not be changed.
 * (The append parameter is set to false.)
 *
 * Event data:
 * $data[0]    The raw arguments for io_saveFile as an array.
 * $data[1]    ns: The colon separated namespace path minus the trailing page name. (false if root ns)
 * $data[2]    page_name: The wiki page name.
 * $data[3]    rev: The page revision, false for current wiki pages.
 *
 * @param string $file filename
 * @param string $content
 * @param string $id page id
 * @param int|bool|string $rev timestamp of revision
 * @return bool
 *
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
function io_writeWikiPage($file, $content, $id, $rev = false)
{
    return Pages::fromConfig()->write((string)$file, (string)$content, (string)$id, $rev ?: false);
}

/**
 * Callback adapter for io_saveFile().
 *
 * @param array $data event data
 * @return bool
 *
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
function _io_writeWikiPage_action($data)
{
    return Pages::fromConfig()->writeAction($data);
}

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
function _io_saveFile($file, $content, $append)
{
    return Writer::fromConfig()->write((string)$file, (string)$content, (bool)$append);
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
function io_saveFile($file, $content, $append = false)
{
    return Writer::fromConfig()->save((string)$file, (string)$content, (bool)$append);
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
function io_replaceInFile($file, $oldline, $newline, $regex = false, $maxlines = 0)
{
    return Writer::fromConfig()->replaceLines(
        (string)$file,
        (string)$oldline,
        (string)$newline,
        (bool)$regex,
        (int)$maxlines
    );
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
function io_deleteFromFile($file, $badline, $regex = false)
{
    return io_replaceInFile($file, $badline, '', $regex);
}

/**
 * Tries to lock a file
 *
 * Locking is only done for io_savefile and uses directories
 * inside $conf['lockdir']
 *
 * It waits maximal 3 seconds for the lock, after this time
 * the lock is assumed to be stale and the function goes on
 *
 * @param string $file filename
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function io_lock($file)
{
    Lock::fromConfig()->acquire((string)$file);
}

/**
 * Unlocks a file
 *
 * @param string $file filename
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function io_unlock($file)
{
    Lock::fromConfig()->release((string)$file);
}

/**
 * Create missing namespace directories and send the IO_NAMESPACE_CREATED events
 * in the order of directory creation. (Parent directories first.)
 *
 * Event data:
 * $data[0]    ns: The colon separated namespace path minus the trailing page name.
 * $data[1]    ns_type: 'pages' or 'media' namespace tree.
 *
 * @param string $id page id
 * @param string $ns_type 'pages' or 'media'
 *
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
function io_createNamespace($id, $ns_type = 'pages')
{
    Namespaces::fromConfig()->create((string)$id, $ns_type);
}

/**
 * Create the directory needed for the given file
 *
 * @param string $file file name
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 */
function io_makeFileDir($file)
{
    Directories::fromConfig()->createFor((string)$file);
}

/**
 * Creates a directory hierachy.
 *
 * @param string $target filename
 * @return bool
 *
 * @link    http://php.net/manual/en/function.mkdir.php
 * @author  <saint@corenova.com>
 * @author  Andreas Gohr <andi@splitbrain.org>
 */
function io_mkdir_p($target)
{
    return Directories::fromConfig()->create((string)$target);
}

/**
 * Recursively delete a directory
 *
 * @param string $path
 * @param bool $removefiles defaults to false which will delete empty directories only
 * @return bool
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function io_rmdir($path, $removefiles = false)
{
    return is_string($path) && Directories::fromConfig()->delete($path, (bool)$removefiles);
}

/**
 * Creates a unique temporary directory and returns
 * its path.
 *
 * @return false|string path to new directory or false
 * @throws Exception
 *
 * @author Michael Klier <chi@chimeric.de>
 */
function io_mktmpdir()
{
    global $conf;
    return Directories::fromConfig()->createTemporary($conf['tmpdir']);
}

/**
 * downloads a file from the net and saves it
 *
 * if $useAttachment is false,
 * - $file is the full filename to save the file, incl. path
 * - if successful will return true, false otherwise
 *
 * if $useAttachment is true,
 * - $file is the directory where the file should be saved
 * - if successful will return the name used for the saved file, false otherwise
 *
 * @param string $url url to download
 * @param string $file path to file or directory where to save
 * @param bool $useAttachment true: try to use name of download, uses otherwise $defaultName
 *                            false: uses $file as path to file
 * @param string $defaultName fallback for if using $useAttachment
 * @param int $maxSize maximum file size
 * @return bool|string          if failed false, otherwise true or the name of the file in the given dir
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Chris Smith <chris@jalakai.co.uk>
 */
function io_download($url, $file, $useAttachment = false, $defaultName = '', $maxSize = 2_097_152)
{
    $download = Download::fromConfig((int)$maxSize);
    if ($useAttachment) {
        return $download->toDirectory((string)$url, (string)$file, (string)$defaultName);
    }
    return $download->toFile((string)$url, (string)$file);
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
function io_rename($from, $to)
{
    return Writer::fromConfig()->rename((string)$from, (string)$to);
}

/**
 * Runs an external command with input and output pipes.
 * Returns the exit code from the process.
 *
 * @param string $cmd
 * @param string $input input pipe
 * @param string $output output pipe
 * @return int exit code from process
 *
 * @author Tom N Harris <tnharris@whoopdedo.org>
 */
function io_exec($cmd, $input, &$output)
{
    return Process::run((string)$cmd, (string)$input, $output);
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
function io_grep($file, $pattern, $max = 0, $backref = false)
{
    return Reader::grep((string)$file, (string)$pattern, (int)$max, (bool)$backref);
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
function io_getSizeFile($file)
{
    return Reader::getSize((string)$file);
}
