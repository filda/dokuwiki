<?php

namespace dokuwiki\Config;

/**
 * The known file extensions and their MIME types
 */
class MimeTypes
{
    /**
     * @param string[] $types the MIME types by extension, a leading ! means that the file is downloaded
     */
    public function __construct(protected readonly array $types)
    {
    }

    public static function fromConfig(): self
    {
        return new self(array_filter(ConfigCascade::fromConfig()->retrieve('mime', ConfigReader::readHash(...))));
    }

    /**
     * returns a hash of mimetypes
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @return string[]
     */
    public function getAll(): array
    {
        return $this->types;
    }

    /**
     * Returns the (known) extension and mimetype of a given filename
     *
     * If $knownOnly is true (the default), then only known extensions
     * are returned.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @return array{string|false, string|false, bool} extension, mimetype and if it should be downloaded
     */
    public function detect(string $file, bool $knownOnly = true): array
    {
        $dot = strrpos($file, '.');
        if ($dot === false) {
            return [false, false, false];
        }
        $ext = strtolower(substr($file, $dot + 1));
        if (!isset($this->types[$ext])) {
            return $knownOnly ? [false, false, false] : [$ext, 'application/octet-stream', true];
        }
        if (str_starts_with($this->types[$ext], '!')) {
            return [$ext, substr($this->types[$ext], 1), true];
        }
        return [$ext, $this->types[$ext], false];
    }
}
