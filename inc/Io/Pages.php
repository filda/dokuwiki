<?php

namespace dokuwiki\Io;

use dokuwiki\Extension\Event;

/**
 * Files of the wiki pages, plugins can change what is read and written
 */
class Pages
{
    public function __construct(
        protected readonly Writer $writer,
        protected readonly Namespaces $namespaces
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(Writer::fromConfig(), Namespaces::fromConfig());
    }

    /**
     * Used to read in a DokuWiki page from file, and send IO_WIKIPAGE_READ events.
     *
     * Generates the action event which delegates to Reader::read().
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
     * @return mixed the content, plugins can return anything
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public function read(string $file, string $id, bool|int|string $rev = false): mixed
    {
        $data = [[$file, true], getNS($id), noNS($id), $rev ?: false];
        return Event::createAndTrigger('IO_WIKIPAGE_READ', $data, $this->readAction(...), false);
    }

    /**
     * The default action of IO_WIKIPAGE_READ
     *
     * @param mixed $data event data
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public function readAction(mixed $data): string|false
    {
        if (is_array($data) && is_array($data[0]) && count($data[0]) === 2) {
            /** @var array{string, bool} $arguments */
            $arguments = $data[0];
            return Reader::read(...$arguments);
        }
        return ''; //callback error
    }

    /**
     * Used to write out a DokuWiki page to file, and send IO_WIKIPAGE_WRITE events.
     *
     * This generates an action event and delegates to Writer::save().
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
     * @return mixed true on success, plugins can return anything
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public function write(string $file, string $content, string $id, bool|int|string $rev = false): mixed
    {
        $rev = $rev ?: false;
        if ($rev === false) {
            $this->namespaces->create($id); // create namespaces as needed
        }
        $data = [[$file, $content, false], getNS($id), noNS($id), $rev];
        return Event::createAndTrigger('IO_WIKIPAGE_WRITE', $data, $this->writeAction(...), false);
    }

    /**
     * The default action of IO_WIKIPAGE_WRITE
     *
     * @param mixed $data event data
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public function writeAction(mixed $data): bool
    {
        if (!is_array($data) || !is_array($data[0]) || count($data[0]) !== 3) {
            return false; //callback error
        }
        /** @var array{string, string|null, bool} $arguments */
        $arguments = array_values($data[0]);
        [$file, $content, $append] = $arguments;
        $ok = $this->writer->save($file, (string)$content, $append);
        // for attic files make sure the file has the mtime of the revision
        if ($ok && is_int($data[3]) && $data[3] > 0) {
            @touch($file, $data[3]);
        }
        return $ok;
    }
}
