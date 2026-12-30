<?php

namespace dokuwiki\File;

/**
 * The files of a media file
 *
 * All methods expect clean IDs.
 */
class MediaPaths
{
    /**
     * @param string $mediaDir the directory of the media files
     * @param string $oldDir the directory of the old revisions
     * @param string $metaDir the directory of the metadata
     */
    public function __construct(
        protected readonly FileNameEncoder $encoder,
        protected readonly string $mediaDir,
        protected readonly string $oldDir,
        protected readonly string $metaDir
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self(
            FileNameEncoder::fromConfig(),
            (string)$conf['mediadir'],
            (string)$conf['mediaolddir'],
            (string)$conf['mediametadir']
        );
    }

    /**
     * returns the full path to the mediafile specified by ID
     *
     * The filename is URL encoded to protect Unicode chars
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param int|null $rev revision timestamp, null for the current file
     */
    public function getMedia(string $id, ?int $rev = null): string
    {
        $path = str_replace(':', '/', $id);
        if ($rev === null) {
            return $this->mediaDir . '/' . $this->encoder->encode($path);
        }
        $extension = (string)mimetype($path)[0];
        $name = substr($path, 0, -1 * strlen($extension) - 1);
        return $this->oldDir . '/' . $this->encoder->encode($name . '.' . $rev . '.' . $extension);
    }

    /**
     * returns the full path to the media's meta file specified by ID and extension
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     */
    public function getMeta(string $id, string $extension): string
    {
        return $this->metaDir . '/' . $this->encoder->encode(str_replace(':', '/', $id)) . $extension;
    }
}
