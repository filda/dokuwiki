<?php

namespace dokuwiki\Io;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Utf8\PhpString;

/**
 * Downloads files
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Chris Smith <chris@jalakai.co.uk>
 */
class Download
{
    /**
     * @param int $maxSize maximum size of the file in bytes
     * @param int $mode permissions of created files, 0 for the default of the system
     */
    public function __construct(
        protected readonly int $maxSize,
        protected readonly int $mode = 0
    ) {
    }

    public static function fromConfig(int $maxSize): self
    {
        global $conf;
        return new self($maxSize, (int)$conf['fperm']);
    }

    /**
     * @param string $file the full filename to save the file, incl. path
     */
    public function toFile(string $url, string $file): bool
    {
        $content = $this->httpClient()->get($url);
        return $content && $this->save($file, $content);
    }

    /**
     * Save under the name of the download
     *
     * @param string $directory where to save the file, with a trailing slash
     * @param string $defaultName for a download without a name
     * @return string|false the name of the saved file, false when it failed
     */
    public function toDirectory(string $url, string $directory, string $defaultName = ''): string|false
    {
        $http = $this->httpClient();
        $content = $http->get($url);
        if (!$content) {
            return false;
        }
        $name = $this->attachmentName($http->resp_headers['content-disposition'] ?? '') ?: $defaultName;
        return $name && $this->save($directory . $name, $content) ? $name : false;
    }

    /**
     * @param mixed $header an array when the server sent it more than once
     */
    protected function attachmentName(mixed $header): string
    {
        if (is_string($header) && preg_match('/attachment;\s*filename\s*=\s*"([^"]*)"/i', $header, $match)) {
            return PhpString::basename($match[1]);
        }
        return '';
    }

    protected function save(string $file, string $content): bool
    {
        $isNew = !file_exists($file);
        $fh = @fopen($file, 'w');
        if (!$fh) {
            return false;
        }
        fwrite($fh, $content);
        fclose($fh);
        if ($isNew && $this->mode) {
            chmod($file, $this->mode);
        }
        return true;
    }

    protected function httpClient(): DokuHTTPClient
    {
        $http = new DokuHTTPClient();
        $http->max_bodysize = $this->maxSize;
        $http->timeout = 25; //max. 25 sec
        $http->keep_alive = false; // we do single ops here, no need for keep-alive
        return $http;
    }
}
