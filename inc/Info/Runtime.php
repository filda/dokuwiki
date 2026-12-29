<?php

namespace dokuwiki\Info;

/**
 * The environment this wiki is running in
 */
class Runtime
{
    /**
     * Get some data about the environment this wiki is running in
     *
     * @return array
     */
    public static function getVersions()
    {
        $data = [];
        $data['php'] = 'PHP ' . PHP_VERSION;

        $osRelease = self::getOsRelease();
        if (isset($osRelease['PRETTY_NAME'])) {
            $data['dist'] = $osRelease['PRETTY_NAME'];
        }

        // php_uname() is not defined when a host lists it in disable_functions
        if (function_exists('php_uname')) {
            $data['os'] = php_uname('s') . ' ' . php_uname('r');
        }
        $data['sapi'] = PHP_SAPI;

        if (getenv('KUBERNETES_SERVICE_HOST')) {
            $data['container'] = 'Kubernetes';
        } elseif (@file_exists('/.dockerenv')) {
            $data['container'] = 'Docker';
        }

        return $data;
    }

    /**
     * Get informational data about the linux distribution this wiki is running on
     *
     * @see https://gist.github.com/natefoo/814c5bf936922dad97ff
     * @return array an os-release array, might be empty
     */
    public static function getOsRelease()
    {
        $reader = fn($file) => @parse_ini_string(preg_replace('/^\s*#.*$/m', '', file_get_contents($file))) ?: [];

        $osRelease = [];
        if (@file_exists('/etc/os-release')) {
            // pretty much any common Linux distribution has this
            $osRelease = $reader('/etc/os-release');
        } elseif (@file_exists('/etc/synoinfo.conf') && @file_exists('/etc/VERSION')) {
            // Synology DSM has its own way
            $synoInfo = $reader('/etc/synoinfo.conf');
            $synoVersion = $reader('/etc/VERSION');
            $osRelease['NAME'] = 'Synology DSM';
            $osRelease['ID'] = 'synology';
            $osRelease['ID_LIKE'] = 'linux';
            $osRelease['VERSION_ID'] = $synoVersion['productversion'] ?? '';
            $osRelease['VERSION'] = $synoVersion['productversion'] ?? '';
            $osRelease['SYNO_MODEL'] = $synoInfo['upnpmodelname'] ?? '';
            $osRelease['PRETTY_NAME'] = trim(implode(' ', [
                $osRelease['NAME'],
                $osRelease['VERSION'],
                $osRelease['SYNO_MODEL']
            ]));
        }
        return $osRelease;
    }
}
