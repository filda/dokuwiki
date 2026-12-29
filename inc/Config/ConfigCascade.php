<?php

namespace dokuwiki\Config;

/**
 * The default, local and protected config files
 */
class ConfigCascade
{
    /**
     * @param array<string, array<string, string[]>> $cascade the files by type and group, see inc/config_cascade.php
     */
    public function __construct(protected readonly array $cascade)
    {
    }

    public static function fromConfig(): self
    {
        global $config_cascade;

        return new self($config_cascade);
    }

    /**
     * Retrieve the requested configuration information
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @template T
     * @param string $type the configuration settings to be read, must be a key of the cascade
     * @param callable(string): array<T> $read processes a configuration file into an array
     * @param mixed[] $params additional params to pass to $read
     * @param (callable(array<T>, array<T>): array<T>)|null $combine combines the already merged values
     *        with the values of the current file, array_merge() by default
     * @return array<T> configuration values
     */
    public function retrieve(string $type, callable $read, array $params = [], ?callable $combine = null): array
    {
        $combine ??= array_merge(...);

        $combined = [];
        foreach ($this->getGroups($type) as $files) {
            foreach ($files as $file) {
                if (file_exists($file)) {
                    $combined = $combine($combined, $read($file, ...$params));
                }
            }
        }
        return $combined;
    }

    /**
     * Return the config files of the given type, they need not exist
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @param string $type the configuration settings to be read, must be a key of the cascade
     * @return string[] list of files, default before local before protected
     */
    public function getFiles(string $type): array
    {
        return array_merge(...$this->getGroups($type));
    }

    /**
     * @return list<string[]>
     */
    protected function getGroups(string $type): array
    {
        if (!isset($this->cascade[$type])) {
            trigger_error('Missing config cascade for "' . $type . '"', E_USER_WARNING);
            return [];
        }

        $groups = [];
        foreach (['default', 'local', 'protected'] as $group) {
            if (!empty($this->cascade[$type][$group])) {
                $groups[] = $this->cascade[$type][$group];
            }
        }
        return $groups;
    }
}
