<?php

namespace dokuwiki\HTTP;

/**
 * Sends a file or the requested parts of it
 */
class RangeRequest
{
    /**
     * Send file contents supporting rangeRequests
     *
     * This function exits the running script
     *
     * @param resource $fh - file handle for an already open file
     * @param int $size - size of the whole file
     * @param string $mime - MIME type of the file
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function send($fh, $size, $mime)
    {
        global $INPUT;

        $ranges = [];
        $isrange = false;

        header('Accept-Ranges: bytes');

        if (!$INPUT->server->has('HTTP_RANGE')) {
            // no range requested - send the whole file
            $ranges[] = [0, $size, $size];
        } else {
            $t = explode('=', $INPUT->server->str('HTTP_RANGE'));
            if (!$t[0] == 'bytes') {
                // we only understand byte ranges - send the whole file
                $ranges[] = [0, $size, $size];
            } else {
                $isrange = true;
                // handle multiple ranges
                $r = explode(',', $t[1]);
                foreach ($r as $x) {
                    $p = explode('-', $x);
                    $start = (int)$p[0];
                    $end = (int)$p[1];
                    if (!$end) $end = $size - 1;
                    if ($start > $end || $start > $size || $end > $size) {
                        Response::status(416);
                        echo 'Bad Range Request!';
                        exit;
                    }
                    $len = $end - $start + 1;
                    $ranges[] = [$start, $end, $len];
                }
            }
        }
        $parts = count($ranges);

        // now send the type and length headers
        if (!$isrange) {
            header("Content-Type: $mime", true);
        } else {
            Response::status(206);
            if ($parts == 1) {
                header("Content-Type: $mime", true);
            } else {
                header('Content-Type: multipart/byteranges; boundary=' . HTTP_MULTIPART_BOUNDARY, true);
            }
        }

        // send all ranges
        for ($i = 0; $i < $parts; $i++) {
            [$start, $end, $len] = $ranges[$i];

            // multipart or normal headers
            if ($parts > 1) {
                echo HTTP_HEADER_LF . '--' . HTTP_MULTIPART_BOUNDARY . HTTP_HEADER_LF;
                echo "Content-Type: $mime" . HTTP_HEADER_LF;
                echo "Content-Range: bytes $start-$end/$size" . HTTP_HEADER_LF;
                echo HTTP_HEADER_LF;
            } else {
                header("Content-Length: $len");
                if ($isrange) {
                    header("Content-Range: bytes $start-$end/$size");
                }
            }

            // send file content
            fseek($fh, $start); //seek to start of range
            $chunk = ($len > HTTP_CHUNK_SIZE) ? HTTP_CHUNK_SIZE : $len;
            while (!feof($fh) && $chunk > 0) {
                @set_time_limit(30); // large files can take a lot of time
                echo fread($fh, $chunk);
                flush();
                $len -= $chunk;
                $chunk = ($len > HTTP_CHUNK_SIZE) ? HTTP_CHUNK_SIZE : $len;
            }
        }
        if ($parts > 1) {
            echo HTTP_HEADER_LF . '--' . HTTP_MULTIPART_BOUNDARY . '--' . HTTP_HEADER_LF;
        }

        // everything should be done here, exit (or return if testing)
        if (defined('SIMPLE_TEST')) return;
        exit;
    }
}
