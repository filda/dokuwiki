<?php

namespace dokuwiki\HTTP;

/**
 * Leaves sending a file to the web server
 */
class FileServer
{
    protected const LIGHTTPD = 1;
    protected const APACHE = 2;
    protected const NGINX = 3;

    /**
     * @param int $method the setting xsendfile
     * @param string $root the installation directory
     * @param string $baseUrl the URL of the installation directory
     * @param array<string, string> $directories the data directories and their default paths in the installation
     */
    public function __construct(
        protected readonly Response $response,
        protected readonly int $method,
        protected readonly string $root,
        protected readonly string $baseUrl,
        protected readonly array $directories
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf;
        return new self(Response::fromRequest(), (int)$conf['xsendfile'], DOKU_INC, DOKU_REL, [
            $conf['mediadir'] => 'data/media/',
            $conf['mediaolddir'] => 'data/media_attic/',
            $conf['cachedir'] => 'data/cache/',
            $conf['savedir'] => 'data/',
        ]);
    }

    /**
     * Let the webserver send the given file via x-sendfile method
     *
     * @param string $file absolute path of file to send
     * @return bool true when the response is complete, false when the file has to be sent by PHP
     * @author Chris Smith <chris@jalakai.co.uk>
     */
    public function send(string $file): bool
    {
        $header = match ($this->method) {
            self::LIGHTTPD => "X-LIGHTTPD-send-file: $file",
            self::APACHE => "X-Sendfile: $file",
            // FS#2388, #2895 nginx needs an internal redirect URL, not a file path.
            self::NGINX => 'X-Accel-Redirect: ' . $this->accelUrl($file),
            default => null,
        };
        if ($header === null) {
            return false;
        }
        $this->response->header($header);
        $this->response->discardOutput();
        return true;
    }

    /**
     * Build the internal redirect URL for nginx's X-Accel-Redirect header
     *
     * Construct a request path from a given file path that nginx can resolve to the file through an `internal`
     * location.
     * A. Files inside the DokuWiki installation are returned as relative paths.
     * B. Standard data directory paths are returned as /data/* paths regardless of their actual location (reconfigured
     *    savedir or mediadir).
     * C. Paths outside the DokuWiki installation are returned with a /_x_accel_redirect/ prefix
     *
     * Nginx admins need to configure appropriate internal location mappings.
     *
     * @param string $file absolute path of the file to send
     * @return string the relative URL for the X-Accel-Redirect header
     */
    public function accelUrl(string $file): string
    {
        $path = $this->accelPath((string)fullpath($file));

        // URL-encode each segment (nginx URL-decodes the redirect target before resolving it)
        return $this->baseUrl . implode('/', array_map(rawurlencode(...), explode('/', $path)));
    }

    /**
     * @param string $file canonical path
     */
    protected function accelPath(string $file): string
    {
        // The installation directory and savedir may carry uncanonicalized segments (the lib/exe entry
        // points define DOKU_INC as __DIR__.'/../../', savedir defaults to the relative './data');
        // canonicalize both sides so the prefix comparisons against the canonicalized $file actually match
        $root = fullpath($this->root) . '/';
        if (str_starts_with($file, $root)) {
            return substr($file, strlen($root));
        }

        $directories = [];
        foreach ($this->directories as $directory => $default) {
            $directories[fullpath($directory) . '/'] = $default;
        }
        // match the most specific (longest) directory first so nested directories win
        uksort($directories, static fn(string $a, string $b) => strlen($b) - strlen($a));
        foreach ($directories as $directory => $default) {
            if (str_starts_with($file, $directory)) {
                return $default . substr($file, strlen($directory));
            }
        }

        return '_x_accel_redirect/' . ltrim($file, '/');
    }
}
