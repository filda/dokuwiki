<?php

namespace dokuwiki\HTTP;

/**
 * Sends resource files from the cache
 */
class CachedFile
{
    /**
     * @param bool $gzip send the compressed version
     * @param bool $debug tell the name of the cache file in a header
     */
    public function __construct(
        protected readonly Response $response,
        protected readonly ConditionalRequest $request,
        protected readonly FileServer $server,
        protected readonly bool $gzip = false,
        protected readonly bool $debug = false
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;
        return new self(
            Response::fromRequest(),
            ConditionalRequest::fromRequest(),
            FileServer::fromConfig(),
            $conf['gzip_output'] && DOKU_HAS_GZIP,
            (bool)$conf['allowdebug']
        );
    }

    /**
     * Set HTTP headers and echo cachefile, if useable
     *
     * This function handles output of cacheable resource files. It ses the needed
     * HTTP headers. If a useable cache is present, it is passed to the web server.
     *
     * @param string $cache cache file name
     * @param bool $isUsable if cache can be used
     * @return bool true when the response is complete, false when the content has to be created
     */
    public function send(string $cache, bool $isUsable): bool
    {
        // check cache age & handle conditional request
        // since the resource files are timestamped, we can use a long max age: 1 year
        $this->response->header('Cache-Control: public, max-age=31536000');
        $this->response->header('Pragma: public');
        if (!$isUsable) {
            return $this->request->answer(time());
        }

        if ($this->request->answer((int)filemtime($cache))) {
            return true;
        }
        if ($this->debug) {
            $this->response->header("X-CacheUsed: $cache");
        }
        if ($this->gzip && self::updateGzip($cache)) {
            $this->sendGzipHeaders();
            readfile($cache . '.gz');
        } elseif (!$this->server->send($cache)) {
            readfile($cache);
        }
        return true;
    }

    /**
     * Cache content and print it
     *
     * @param string $file file name
     */
    public function store(string $file, string $content): void
    {
        io_saveFile($file, $content);
        if (DOKU_HAS_GZIP) {
            io_saveFile("$file.gz", $content);
        }

        if ($this->gzip) {
            $this->sendGzipHeaders();
            echo gzencode($content, 9, FORCE_GZIP);
        } else {
            echo $content;
        }
    }

    /**
     * Check for a gzipped version and create if necessary
     *
     * return true if there exists a gzip version of the uncompressed file
     * (samepath/samefilename.sameext.gz) created after the uncompressed file
     *
     * @author Chris Smith <chris.eureka@jalakai.co.uk>
     */
    public static function updateGzip(string $file): bool
    {
        if (!DOKU_HAS_GZIP) {
            return false;
        }
        $gzip = $file . '.gz';
        if (!file_exists($gzip) || filemtime($gzip) < filemtime($file)) {
            return copy($file, 'compress.zlib://' . $gzip);
        }
        return true;
    }

    protected function sendGzipHeaders(): void
    {
        $this->response->header('Vary: Accept-Encoding');
        $this->response->header('Content-Encoding: gzip');
    }
}
