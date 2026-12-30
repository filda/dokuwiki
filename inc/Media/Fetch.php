<?php

namespace dokuwiki\Media;

use dokuwiki\Extension\Event;
use dokuwiki\HTTP\Headers;
use dokuwiki\HTTP\Response;
use dokuwiki\Utf8\PhpString;

/**
 * Sends media files, see lib/exe/fetch.php
 *
 * @phpstan-type FetchData array{
 *     media: string, file: string, orig: string|null, mime: string, download: bool, cache: int, ext: string,
 *     width: int, height: int, fit: bool, status: int, statusmessage: string|null, ispublic: bool,
 *     csp: array<string, string|string[]>
 * }
 */
class Fetch
{
    protected string $extension;
    protected string $mime;
    protected bool $download;

    /** @var string|null the local file, known after checkFileStatus() */
    protected ?string $file = null;

    /**
     * @param string $media media ID or external URL
     * @param int $cache remaining cache time in seconds (-1 for $conf['cache'], 0 for no-cache)
     * @param int $width
     * @param int $height
     * @param bool $fit fit the image into the size instead of cropping it
     * @param string $rev
     * @param string $token for external and resized images
     */
    public function __construct(
        protected string $media,
        protected readonly int $cache = -1,
        protected readonly int $width = 0,
        protected readonly int $height = 0,
        protected readonly bool $fit = false,
        protected readonly string $rev = '',
        protected readonly string $token = ''
    ) {
        [$extension, $mime, $download] = mimetype($media, false);
        $this->extension = $extension === false ? 'unknown' : $extension;
        $this->mime = $extension === false ? 'application/octet-stream' : $mime;
        $this->download = $extension === false || $download;
    }

    /**
     * The media file for the current request
     */
    public static function fromRequest(): self
    {
        global $INPUT;

        $rev = (string)preg_replace('/\D/', '', $INPUT->str('rev'));
        $INPUT->set('rev', $rev);

        return new self(
            stripctl(getID('media', false)), // no cleaning except control chars - maybe external
            self::calcCache($INPUT->str('cache')),
            $INPUT->int('w'),
            $INPUT->int('h'),
            $INPUT->bool('fit'),
            $rev,
            $INPUT->str('tok')
        );
    }

    /**
     * Send the media file
     */
    public function out(): void
    {
        $data = $this->eventData(...$this->checkFileStatus());
        $this->setGlobals();

        if (!$this->sendStatus($data)) {
            return;
        }
        $this->resize($data);

        // finally send the file to the client
        $evt = new Event('MEDIA_SENDFILE', $data);
        if ($evt->advise_before()) {
            /** @var FetchData $data */
            self::sendFile(
                $data['file'],
                $data['mime'],
                (bool)$data['download'],
                (int)$data['cache'],
                (bool)$data['ispublic'],
                $data['orig'],
                $data['csp']
            );
        }
        // Do something after the download finished.
        $evt->advise_after();  // will not be emitted on 304 or x-sendfile
    }

    /**
     * Plugins can read these in the events, the data has no revision
     */
    protected function setGlobals(): void
    {
        global $MEDIA, $REV, $EXT, $MIME, $CACHE;

        $MEDIA = $this->media;
        $REV = $this->rev;
        $EXT = $this->extension;
        $MIME = $this->mime;
        $CACHE = $this->cache;
    }

    /**
     * Prepare the data for plugin events
     *
     * @return array<string, mixed>
     */
    protected function eventData(int $status, ?string $message): array
    {
        return [
            'media' => $this->media,
            'file' => $this->file,
            'orig' => $this->file,
            'mime' => $this->mime,
            'download' => $this->download,
            'cache' => $this->cache,
            'ext' => $this->extension,
            'width' => $this->width,
            'height' => $this->height,
            'fit' => $this->fit,
            'status' => $status,
            'statusmessage' => $message,
            'ispublic' => media_ispublic($this->media),
            'csp' => [
                'default-src' => "'none'",
                'style-src' => "'unsafe-inline'",
                'media-src' => "'self'",
                'object-src' => "'self'",
                'font-src' => "'self' data:",
                'form-action' => "'none'",
                'frame-ancestors' => "'self'",
            ]
        ];
    }

    /**
     * Send the status unless it is 200
     *
     * @param array<string, mixed> $data
     * @return bool false when there is no file to send
     */
    protected function sendStatus(array &$data): bool
    {
        // @phpstan-ignore parameterByRef.type (the event passes the data by reference)
        $evt = new Event('FETCH_MEDIA_STATUS', $data);
        if ($evt->advise_before()) {
            /** @var FetchData $data */
            $status = $data['status'];
            $message = (string)$data['statusmessage'];
            // redirects
            if ($status > 300 && $status <= 304) {
                send_redirect($message);
                return false; // only in tests, send_redirect() exits
            }
            // send any non 200 status
            if ($status != 200) {
                http_status($status, $message);
            }
            // stop on errors
            if ($status > 203) {
                echo $message;
                return false;
            }
        }
        $evt->advise_after();
        return true;
    }

    /**
     * Resize or crop an image
     *
     * @param array<string, mixed> $data
     */
    protected function resize(array &$data): void
    {
        // @phpstan-ignore parameterByRef.type (the event passes the data by reference)
        $evt = new Event('MEDIA_RESIZE', $data);
        if ($evt->advise_before() && $this->isResizable()) {
            /** @var FetchData $data */
            if ($this->height && $this->width && !$this->fit) {
                $data['file'] = media_crop_image($data['file'], $this->extension, $this->width, $this->height);
            } else {
                // the bounding-box fit (detail previews) must not enlarge a small image
                $data['file'] = media_resize_image(
                    $data['file'],
                    $this->extension,
                    $this->width,
                    $this->height,
                    !$this->fit
                );
            }
        }
        $evt->advise_after();
    }

    protected function isResizable(): bool
    {
        return $this->mime !== 'image/svg+xml' &&
            str_starts_with($this->mime, 'image') &&
            ($this->width || $this->height);
    }

    /**
     * Find the local file and check the preconditions, external files are downloaded into the cache
     *
     * @return array{int, string|null} status and message
     *
     * @author Gerry Weissbach <gerry.w@gammaproduction.de>
     */
    public function checkFileStatus(): array
    {
        if (media_isexternal($this->media)) {
            //check token for external image and additional for resized and cached images
            if (!$this->isTokenValid()) {
                return [412, 'Precondition Failed'];
            }
            //handle external images
            if (str_starts_with($this->mime, 'image/')) {
                $this->file = media_get_from_URL($this->media, $this->extension, $this->cache) ?: null;
            }
            if ($this->file === null) {
                //download failed - redirect to original URL
                return [302, $this->media];
            }
        } else {
            $this->media = cleanID($this->media);
            if (empty($this->media)) {
                return [400, 'Bad request'];
            }
            // check token for resized images
            if (($this->width || $this->height) && !$this->isTokenValid()) {
                return [412, 'Precondition Failed'];
            }

            //check permissions (namespace only)
            if (auth_quickaclcheck(mediaAclPath($this->media)) < AUTH_READ) {
                return [403, 'Forbidden'];
            }
            $this->file = mediaFN($this->media, $this->rev);
        }

        //check file existance
        if (!file_exists($this->file)) {
            return [404, 'Not Found'];
        }

        return [200, null];
    }

    protected function isTokenValid(): bool
    {
        return media_get_token($this->media, $this->width, $this->height) === $this->token;
    }

    public function getMedia(): string
    {
        return $this->media;
    }

    public function getFile(): ?string
    {
        return $this->file;
    }

    /**
     * Set headers and send the file to the client
     *
     * The $cache parameter influences how long files may be kept in caches, the $public parameter
     * influences if this caching may happen in public proxis or in the browser cache only FS#2734
     *
     * This function will abort the current script when a 304 is sent or file sending is handled
     * through x-sendfile
     *
     * @param string $file local file to send
     * @param string $mime mime type of the file
     * @param bool $dl set to true to force a browser download
     * @param int $cache remaining cache time in seconds (-1 for $conf['cache'], 0 for no-cache)
     * @param bool $public is this a public ressource or a private one?
     * @param string|null $orig original file to send - the file name will be used for the Content-Disposition
     * @param array<string, string|string[]> $csp The ContentSecurityPolicy to send
     * @param Response|null $response the current response when not given
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Ben Coburn <btcoburn@silicodon.net>
     * @author Gerry Weissbach <dokuwiki@gammaproduction.de>
     *
     */
    public static function sendFile(
        string $file,
        string $mime,
        bool $dl,
        int $cache,
        bool $public = false,
        ?string $orig = null,
        array $csp = [],
        ?Response $response = null
    ): void {
        global $conf;
        $response ??= Response::fromRequest();

        // send mime headers
        $response->header("Content-Type: $mime");

        // send security policy if given
        if ($csp !== []) {
            Headers::contentSecurityPolicy($csp, $response);
        }

        // calculate cache times
        if ($cache == -1) {
            $maxage  = max($conf['cachetime'], 3600); // cachetime or one hour
            $expires = time() + $maxage;
        } elseif ($cache > 0) {
            $maxage  = $cache; // given time
            $expires = time() + $maxage;
        } else { // $cache == 0
            $maxage  = 0;
            $expires = 0; // 1970-01-01
        }

        // smart http caching headers
        if ($maxage) {
            if ($public) {
                // cache publically
                $response->header('Expires: ' . gmdate("D, d M Y H:i:s", $expires) . ' GMT');
                $response->header('Cache-Control: public, proxy-revalidate, no-transform, max-age=' . $maxage);
            } else {
                // cache in browser
                $response->header('Expires: ' . gmdate("D, d M Y H:i:s", $expires) . ' GMT');
                $response->header('Cache-Control: private, no-transform, max-age=' . $maxage);
            }
        } else {
            // no cache at all
            $response->header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
            $response->header('Cache-Control: no-cache, no-transform');
        }

        //send important headers first, script stops here if '304 Not Modified' response
        http_conditionalRequest(file_exists($file) ? (int)filemtime($file) : 0);

        //download or display? Use the current $file if $orig is not set.
        $response->header(
            'Content-Disposition: ' . ($dl ? 'attachment' : 'inline') . ';' .
            self::rfc2231Encode('filename', PhpString::basename($orig ?: $file)) . ';'
        );

        //use x-sendfile header to pass the delivery to compatible webservers
        http_sendfile($file);

        // send file contents
        $fp = is_readable($file) ? fopen($file, 'rb') : false;
        if ($fp) {
            http_rangeRequest($fp, (int)filesize($file), $mime);
        } else {
            http_status(500);
            echo "Could not read $file - bad permissions?";
        }
    }

    /**
     * Try an rfc2231 compatible encoding. This ensures correct
     * interpretation of filenames outside of the ASCII set.
     * This seems to be needed for file names with e.g. umlauts that
     * would otherwise decode wrongly in IE.
     *
     * There is no additional checking, just the encoding and setting the key=value for usage in headers
     *
     * @author Gerry Weissbach <gerry.w@gammaproduction.de>
     * @param string $name      name of the field to be set in the header() call
     * @param string $value     value of the field to be set in the header() call
     * @param string $charset   used charset for the encoding of value
     * @param string $lang      language used.
     * @return string           in the format " name=value" for values WITHOUT special characters
     * @return string           in the format " name*=charset'lang'value" for values WITH special characters
     */
    public static function rfc2231Encode(
        string $name,
        string $value,
        string $charset = 'utf-8',
        string $lang = 'en'
    ): string {
        $internal = preg_replace_callback(
            '/[\x00-\x20*\'%()<>@,;:\\\\"\/[\]?=\x80-\xFF]/',
            static fn($match) => rawurlencode($match[0]),
            $value
        );
        if ($value !== $internal) {
            return ' ' . $name . '*=' . $charset . "'" . $lang . "'" . $internal;
        }
        return ' ' . $name . '="' . $value . '"';
    }

    /**
     * Returns the wanted cachetime in seconds
     *
     * Resolves named constants
     *
     * @author  Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $cache
     * @return int cachetime in seconds
     */
    public static function calcCache(string $cache): int
    {
        global $conf;

        return match (strtolower($cache)) {
            'nocache' => 0, //never cache
            'recache' => $conf['cachetime'], //use standard cache
            default => -1, //cache endless
        };
    }
}
