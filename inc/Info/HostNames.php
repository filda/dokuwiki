<?php

namespace dokuwiki\Info;

/**
 * Names of the computers with the given addresses
 */
class HostNames
{
    public function __construct(private readonly bool $lookup)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((bool)$conf['dnslookups']);
    }

    /**
     * Convert one or more comma separated IPs to hostnames
     *
     * If $conf['dnslookups'] is disabled it simply returns the input string
     *
     * @param string $ips comma separated list of IP addresses
     * @return string a comma separated list of hostnames
     * @author Glen Harris <astfgl@iamnota.org>
     *
     */
    public function get($ips)
    {
        if (!$this->lookup) return $ips;

        $hosts = [];
        $ips = explode(',', $ips);

        if (is_array($ips)) {
            foreach ($ips as $ip) {
                $hosts[] = gethostbyaddr(trim($ip));
            }
            return implode(',', $hosts);
        }
        return gethostbyaddr(trim($ips));
    }
}
