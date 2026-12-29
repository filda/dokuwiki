<?php

namespace dokuwiki\Info;

/**
 * DokuWiki's version
 */
class Version
{
    /**
     * Return DokuWiki's version (split up in date and type)
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getData()
    {
        $version = [];
        //import version string
        if (file_exists(DOKU_INC . 'VERSION')) {
            //official release
            $version['date'] = trim(io_readFile(DOKU_INC . 'VERSION'));
            $version['type'] = 'Release';
        } elseif (is_dir(DOKU_INC . '.git')) {
            $version['type'] = 'Git';
            $version['date'] = 'unknown';

            // First try to get date and commit hash by calling Git. The
            // --pretty=reference format ("hash (subject, date)") avoids percent
            // placeholders, which escapeshellarg() turns into spaces on Windows.
            if (function_exists('shell_exec')) {
                $args = ['git', 'log', '-1', '--pretty=reference'];
                $commitInfo = shell_exec(implode(' ', array_map(escapeshellarg(...), $args)));
                if (preg_match('/^([0-9a-f]{7,40}) \(.*, (\d{4}-\d{2}-\d{2})\)$/', trim((string)$commitInfo), $m)) {
                    $version['sha'] = $m[1];
                    $version['date'] = $m[2];
                    return $version;
                }
            }

            // we cannot use git on the shell -- let's do it manually!
            if (file_exists(DOKU_INC . '.git/HEAD')) {
                $headCommit = trim(file_get_contents(DOKU_INC . '.git/HEAD'));
                if (str_starts_with($headCommit, 'ref: ')) {
                    // it is something like `ref: refs/heads/master`
                    $headCommit = substr($headCommit, 5);
                    $pathToHead = DOKU_INC . '.git/' . $headCommit;
                    if (file_exists($pathToHead)) {
                        $headCommit = trim(file_get_contents($pathToHead));
                    } else {
                        $packedRefs = file_get_contents(DOKU_INC . '.git/packed-refs');
                        if (!preg_match("~([[:xdigit:]]+) $headCommit~", $packedRefs, $matches)) {
                            # ref not found in pack file
                            return $version;
                        }
                        $headCommit = $matches[1];
                    }
                }
                // At this point $headCommit is a SHA
                $version['sha'] = $headCommit;

                // Get commit date from Git object
                $subDir = substr($headCommit, 0, 2);
                $fileName = substr($headCommit, 2);
                $gitCommitObject = DOKU_INC . ".git/objects/$subDir/$fileName";
                if (file_exists($gitCommitObject) && function_exists('zlib_decode')) {
                    $commit = zlib_decode(file_get_contents($gitCommitObject));
                    $committerLine = explode("\n", $commit)[3];
                    $committerData = explode(' ', $committerLine);
                    end($committerData);
                    $ts = prev($committerData);
                    if ($ts && $date = date('Y-m-d', $ts)) {
                        $version['date'] = $date;
                    }
                }
            }
        } else {
            global $updateVersion;
            $version['date'] = 'update version ' . $updateVersion;
            $version['type'] = 'snapshot?';
        }
        return $version;
    }

    /**
     * Return DokuWiki's version
     *
     * This returns the version in the form "Type Date (SHA)". Where type is either
     * "Release" or "Git" and date is the date of the release or the date of the
     * last commit. SHA is the short SHA of the last commit - this is only added on
     * git checkouts.
     *
     * If no version can be determined "snapshot? update version XX" is returned.
     * Where XX represents the update version number set in doku.php.
     *
     * @return string The version string e.g. "Release 2023-04-04a"
     * @author Anika Henke <anika@selfthinker.org>
     */
    public static function getString()
    {
        $version = self::getData();
        $sha = empty($version['sha']) ? '' : ' (' . $version['sha'] . ')';
        return $version['type'] . ' ' . $version['date'] . $sha;
    }
}
