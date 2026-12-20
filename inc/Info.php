<?php

namespace dokuwiki;

/**
 * Basic Information about DokuWiki
 *
 * @todo much of infoutils should be moved here
 */
class Info
{
    /**
     * Parse the given version string into its parts
     *
     * @param string $version
     * @return array
     * @throws \Exception
     */
    public static function parseVersionString($version)
    {
        $return = [
            'type' => '', // stable, rc, dev
            'date' => '', // YYYY-MM-DD
            'hotfix' => '', // a, b, c, ...
            'version' => '', // sortable, full version string
            'codename' => '', // codename
            'commit' => '', // commit of a dev build
            'raw' => $version, // raw version string as given
        ];

        if (preg_match('/^(rc|dev)?(\d{4}-\d{2}-\d{2})([a-z]*)/', $version, $matches)) {
            $return['date'] = $matches[2];
            $return['type'] = $matches[1] ?: 'stable';
            if ($matches[3]) {
                $return['hotfix'] = $matches[3];
            }
        } else {
            throw new \Exception('failed to parse version string');
        }

        [, $return['codename']] = sexplode(' ', $version, 2);
        $return['codename'] = trim($return['codename'], ' "');
        // a dev build carries its commit where a release has its codename: dev2026-12-20 a1b2c3d
        if ($return['type'] === 'dev') {
            $return['commit'] = $return['codename'];
            $return['codename'] = '';
        }

        $return['version'] = $return['date'];
        $return['version'] .= in_array($return['type'], ['rc', 'dev']) ? $return['type'] : $return['hotfix'];

        return $return;
    }
}
