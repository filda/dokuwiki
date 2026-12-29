<?php

namespace dokuwiki\HTTP;

/**
 * Answers conditional requests, the browser asks if its copy is still current
 *
 * @link     http://simonwillison.net/2003/Apr/23/conditionalGet/
 * @author   Simon Willison <swillison@gmail.com>
 */
class ConditionalRequest
{
    /**
     * @param string $modifiedSince the header If-Modified-Since, empty when it was not sent
     * @param string $noneMatch the header If-None-Match, empty when it was not sent
     */
    public function __construct(
        protected readonly Response $response,
        protected readonly string $modifiedSince = '',
        protected readonly string $noneMatch = ''
    ) {
    }

    public static function fromRequest(): self
    {
        global $INPUT;
        return new self(
            Response::fromRequest(),
            $INPUT->server->filter('stripslashes')->str('HTTP_IF_MODIFIED_SINCE'),
            $INPUT->server->filter('stripslashes')->str('HTTP_IF_NONE_MATCH')
        );
    }

    /**
     * Sets the headers for conditional requests and the status 304 when the copy of the browser is current
     *
     * @param int $timestamp lastmodified time of the content
     * @return bool true when the response is complete, no content must follow
     */
    public function answer(int $timestamp): bool
    {
        $lastModified = gmdate('D, d M Y H:i:s', $timestamp) . ' GMT';
        $etag = '"' . hash('sha256', $lastModified) . '"';
        $this->response->header("Last-Modified: $lastModified");
        $this->response->header("ETag: $etag");

        if (!$this->isCurrent($lastModified, $etag)) {
            return false;
        }
        $this->response->status(304);
        $this->response->discardOutput();
        return true;
    }

    /**
     * At least one of the headers is needed and each one that was sent has to match
     */
    protected function isCurrent(string $lastModified, string $etag): bool
    {
        return ($this->noneMatch || $this->modifiedSince)
            && (!$this->noneMatch || $this->noneMatch === $etag)
            && (!$this->modifiedSince || $this->modifiedSince === $lastModified);
    }
}
