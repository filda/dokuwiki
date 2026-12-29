<?php

namespace dokuwiki\HTTP;

/**
 * Sends a file or the requested parts of it
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
class RangeRequest
{
    /**
     * @param string|null $range the header Range, null when it was not sent
     */
    public function __construct(
        protected readonly Response $response,
        protected readonly ?string $range = null
    ) {
    }

    public static function fromRequest(): self
    {
        global $INPUT;
        return new self(
            Response::fromRequest(),
            $INPUT->server->has('HTTP_RANGE') ? $INPUT->server->str('HTTP_RANGE') : null
        );
    }

    /**
     * Send file contents supporting rangeRequests
     *
     * @param resource $fh file handle for an already open file
     * @param int $size size of the whole file
     * @param string $mime MIME type of the file
     */
    public function send($fh, int $size, string $mime): void
    {
        $this->response->header('Accept-Ranges: bytes');

        $list = $this->rangeList();
        if ($list === null) {
            $this->response->header("Content-Type: $mime");
            $this->response->header("Content-Length: $size");
            $this->sendPart($fh, 0, $size);
            return;
        }

        $ranges = $this->parseRanges($list, $size);
        if ($ranges === null) {
            $this->response->status(416);
            echo 'Bad Range Request!';
            return;
        }

        $this->response->status(206);
        if (count($ranges) === 1) {
            [$start, $end] = $ranges[0];
            $this->response->header("Content-Type: $mime");
            $this->response->header('Content-Length: ' . ($end - $start + 1));
            $this->response->header("Content-Range: bytes $start-$end/$size");
            $this->sendPart($fh, $start, $end - $start + 1);
        } else {
            $this->sendMultipart($fh, $ranges, $size, $mime);
        }
    }

    /**
     * @return string|null the ranges without the unit, null to send the whole file
     */
    protected function rangeList(): ?string
    {
        if ($this->range === null) {
            return null;
        }
        $parts = explode('=', $this->range);
        return $parts[0] ? $parts[1] ?? '' : null;
    }

    /**
     * @param string $list such as 0-99,200-
     * @return list<array{int, int}>|null first and last byte of each range, null for a bad range
     */
    protected function parseRanges(string $list, int $size): ?array
    {
        $ranges = [];
        foreach (explode(',', $list) as $range) {
            $parts = explode('-', $range);
            $start = (int)$parts[0];
            $end = (int)($parts[1] ?? 0) ?: $size - 1;
            if ($start > $end || $start > $size || $end > $size) {
                return null;
            }
            $ranges[] = [$start, $end];
        }
        return $ranges;
    }

    /**
     * @param resource $fh
     * @param list<array{int, int}> $ranges
     */
    protected function sendMultipart($fh, array $ranges, int $size, string $mime): void
    {
        $this->response->header('Content-Type: multipart/byteranges; boundary=' . HTTP_MULTIPART_BOUNDARY);
        foreach ($ranges as [$start, $end]) {
            echo HTTP_HEADER_LF . '--' . HTTP_MULTIPART_BOUNDARY . HTTP_HEADER_LF;
            echo "Content-Type: $mime" . HTTP_HEADER_LF;
            echo "Content-Range: bytes $start-$end/$size" . HTTP_HEADER_LF;
            echo HTTP_HEADER_LF;
            $this->sendPart($fh, $start, $end - $start + 1);
        }
        echo HTTP_HEADER_LF . '--' . HTTP_MULTIPART_BOUNDARY . '--' . HTTP_HEADER_LF;
    }

    /**
     * @param resource $fh
     */
    protected function sendPart($fh, int $start, int $length): void
    {
        fseek($fh, $start);
        while (!feof($fh) && $length > 0) {
            @set_time_limit(30); // large files can take a lot of time
            echo fread($fh, min($length, HTTP_CHUNK_SIZE));
            flush();
            $length -= HTTP_CHUNK_SIZE;
        }
    }
}
