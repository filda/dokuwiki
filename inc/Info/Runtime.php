<?php

namespace dokuwiki\Info;

/**
 * The environment this wiki is running in
 */
class Runtime
{
    /**
     * @param string $root the root of the file system, with a trailing slash
     */
    public function __construct(protected readonly string $root = '/')
    {
    }

    /**
     * Get some data about the environment this wiki is running in
     *
     * @return array<string, string>
     */
    public function getVersions(): array
    {
        $data = [];
        $data['php'] = 'PHP ' . PHP_VERSION;

        $osRelease = $this->getOsRelease();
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
        } elseif ($this->exists('.dockerenv')) {
            $data['container'] = 'Docker';
        }

        return $data;
    }

    /**
     * Get informational data about the linux distribution this wiki is running on
     *
     * @see https://gist.github.com/natefoo/814c5bf936922dad97ff
     * @return array<string, string> an os-release array, might be empty
     */
    public function getOsRelease(): array
    {
        if ($this->exists('etc/os-release')) {
            // pretty much any common Linux distribution has this
            return $this->readIni('etc/os-release');
        }
        if (!$this->exists('etc/synoinfo.conf') || !$this->exists('etc/VERSION')) {
            return [];
        }

        // Synology DSM has its own way
        $version = $this->readIni('etc/VERSION')['productversion'] ?? '';
        $model = $this->readIni('etc/synoinfo.conf')['upnpmodelname'] ?? '';
        return [
            'NAME' => 'Synology DSM',
            'ID' => 'synology',
            'ID_LIKE' => 'linux',
            'VERSION_ID' => $version,
            'VERSION' => $version,
            'SYNO_MODEL' => $model,
            'PRETTY_NAME' => trim("Synology DSM $version $model"),
        ];
    }

    /**
     * Silenced, a file outside of open_basedir raises a warning
     */
    protected function exists(string $file): bool
    {
        return @file_exists($this->root . $file);
    }

    /**
     * Silenced, the files are not made for PHP and may have a syntax it does not know
     *
     * @return array<string, string>
     */
    protected function readIni(string $file): array
    {
        $values = @parse_ini_string(
            (string)preg_replace('/^\s*#.*$/m', '', (string)file_get_contents($this->root . $file))
        );
        return array_filter($values ?: [], is_string(...));
    }
}
