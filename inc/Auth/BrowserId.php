<?php

namespace dokuwiki\Auth;

/**
 * Identifies the browser of a session
 */
class BrowserId
{
    public function __construct(
        private readonly string $userAgent,
        private readonly string $language,
        private readonly string $ip
    ) {
    }

    /**
     * Get a hash of the browser and the network
     *
     * The first half of the IP address is used, so it can change within the network.
     */
    public function get(): string
    {
        $address = (string)inet_pton($this->ip);
        $network = substr($address, 0, intdiv(strlen($address), 2));
        return hash('sha256', implode("\n", [$this->userAgent, $this->language, $network]));
    }
}
