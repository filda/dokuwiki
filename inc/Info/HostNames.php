<?php

namespace dokuwiki\Info;

/**
 * Names of the computers with the given addresses
 */
class HostNames
{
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
    public static function get($ips)
    {
        global $conf;
        if (!$conf['dnslookups']) return $ips;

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
