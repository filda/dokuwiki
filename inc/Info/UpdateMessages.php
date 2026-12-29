<?php

namespace dokuwiki\Info;

use dokuwiki\HTTP\DokuHTTPClient;
use dokuwiki\Logger;

/**
 * Messages from upstream about updates and security problems
 */
class UpdateMessages
{
    protected const MAX_AGE = 60 * 60 * 24;

    /**
     * @param string $url where to download the messages
     * @param string $cacheFile where to keep them
     * @param string $script the main script, new messages are fetched when it changed
     */
    public function __construct(
        protected readonly string $url,
        protected readonly string $cacheFile,
        protected readonly string $script
    ) {
    }

    /**
     * Get the current messages, download them when the cached ones are too old
     *
     * @return string[]
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function get(): array
    {
        if ($this->isOutdated()) {
            $this->download();
        } else {
            Logger::debug('checkUpdateMessages(): messages up to date');
        }
        return array_values(array_filter(explode("\n%\n", (string)io_readFile($this->cacheFile))));
    }

    protected function isOutdated(): bool
    {
        if (!file_exists($this->cacheFile)) {
            return true;
        }
        $modified = filemtime($this->cacheFile);
        return $modified < time() - self::MAX_AGE
            || (file_exists($this->script) && $modified < filemtime($this->script));
    }

    protected function download(): void
    {
        // other requests shall not download too, and a failed download is not repeated at once
        if (is_writable(file_exists($this->cacheFile) ? $this->cacheFile : dirname($this->cacheFile))) {
            touch($this->cacheFile);
        }
        Logger::debug(
            sprintf(
                'checkUpdateMessages(): downloading messages to %s%s',
                $this->cacheFile,
                str_starts_with($this->url, 'https') ? ' (with SSL)' : ' (without SSL)'
            )
        );
        $http = $this->httpClient();
        $http->timeout = 12;
        $response = $http->get($this->url);
        if (is_string($response) && ($response === '' || str_ends_with(trim($response), '%'))) {
            // basic sanity check that this is either an empty string response (ie "no messages")
            // or it looks like one of our messages, not WiFi login or other interposed response
            io_saveFile($this->cacheFile, $response);
        } else {
            Logger::debug('checkUpdateMessages(): unexpected HTTP response received', $http->error);
        }
    }

    protected function httpClient(): DokuHTTPClient
    {
        return new DokuHTTPClient();
    }
}
