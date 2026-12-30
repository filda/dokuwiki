<?php

namespace dokuwiki\File;

/**
 * The files of a page
 *
 * All methods expect clean IDs.
 */
class PagePaths
{
    /**
     * @param string $pageDir the directory of the pages
     * @param string $oldDir the directory of the old revisions
     * @param string $metaDir the directory of the metadata
     * @param string $lockDir the directory of the locks
     * @param string $compression the extension of compressed old revisions, empty for none
     */
    public function __construct(
        protected readonly FileNameEncoder $encoder,
        protected readonly string $pageDir,
        protected readonly string $oldDir,
        protected readonly string $metaDir,
        protected readonly string $lockDir,
        protected readonly string $compression = ''
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self(
            FileNameEncoder::fromConfig(),
            (string)$conf['datadir'],
            (string)$conf['olddir'],
            (string)$conf['metadir'],
            (string)$conf['lockdir'],
            (string)$conf['compression']
        );
    }

    /**
     * returns the full path to the datafile specified by ID and optional revision
     *
     * The filename is URL encoded to protect Unicode chars
     *
     * @param int $rev page revision, 0 for current
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function getPage(string $id, int $rev = 0): string
    {
        if ($rev === 0) {
            return $this->pageDir . '/' . $this->encode($id) . '.txt';
        }

        $path = $this->oldDir . '/' . $this->encode($id) . '.' . $rev . '.txt';
        if (!$this->compression) {
            return $path;
        }
        //test for extensions here, we want to read both compressions
        foreach (['.gz', '.bz2'] as $extension) {
            if (file_exists($path . $extension)) {
                return $path . $extension;
            }
        }
        //file doesnt exist yet, so we take the configured extension
        return $path . '.' . $this->compression;
    }

    /**
     * Returns the full path to the file for locking the page while editing.
     *
     * @author Ben Coburn <btcoburn@silicodon.net>
     */
    public function getLock(string $id): string
    {
        return $this->lockDir . '/' . md5($id) . '.lock'; // NOSONAR only a file name
    }

    /**
     * returns the full path to the meta file specified by ID and extension
     *
     * @author Steven Danz <steven-danz@kc.rr.com>
     */
    public function getMeta(string $id, string $extension): string
    {
        return $this->metaDir . '/' . $this->encode($id) . $extension;
    }

    /**
     * returns an array of full paths to all metafiles of a given ID
     *
     * @author Esther Brunner <esther@kaffeehaus.ch>
     * @author Michael Hamann <michael@content-space.de>
     *
     * @return string[]
     */
    public function getMetaFiles(string $id): array
    {
        $base = $this->getMeta($id, '');
        $files = glob($base . '.*', GLOB_MARK) ?: [];
        // filter files like foo.bar.meta when $id == 'foo'
        return preg_grep('/^' . preg_quote($base, '/') . '\.[^.\/]*$/u', $files) ?: [];
    }

    protected function encode(string $id): string
    {
        return $this->encoder->encode(str_replace(':', '/', $id));
    }
}
