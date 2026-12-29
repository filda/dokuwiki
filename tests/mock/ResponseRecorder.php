<?php

namespace dokuwiki\test\mock;

use dokuwiki\HTTP\Response;

/**
 * Records the headers instead of sending them
 */
class ResponseRecorder extends Response
{
    /** @var string[] */
    public array $headers = [];

    public int $code = 200;

    public bool $isDiscarded = false;

    public function header(string $header, int $code = 0): void
    {
        $this->headers[] = $header;
        $this->code = $code ?: $this->code;
    }

    public function discardOutput(): void
    {
        $this->isDiscarded = true;
    }
}
