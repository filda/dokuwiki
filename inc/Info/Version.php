<?php

namespace dokuwiki\Info;

/**
 * DokuWiki's version
 */
class Version
{
    /**
     * @param string $directory the installation directory, with a trailing slash
     * @param string $updateVersion the update version number set in doku.php
     */
    public function __construct(
        protected readonly string $directory,
        protected readonly string $updateVersion
    ) {
    }

    /**
     * Return DokuWiki's version (split up in date and type)
     *
     * @return array{type: string, date: string, sha?: string}
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function getData(): array
    {
        if (file_exists($this->directory . 'VERSION')) {
            return ['date' => trim((string)io_readFile($this->directory . 'VERSION')), 'type' => 'Release'];
        }
        if (is_dir($this->directory . '.git')) {
            return ['type' => 'Git', ...$this->askGit() ?? $this->readGit()];
        }
        return ['date' => 'update version ' . $this->updateVersion, 'type' => 'snapshot?'];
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
    public function getString(): string
    {
        $version = $this->getData();
        $sha = empty($version['sha']) ? '' : ' (' . $version['sha'] . ')';
        return $version['type'] . ' ' . $version['date'] . $sha;
    }

    /**
     * Get date and hash of the last commit by calling Git
     *
     * @return array{date: string, sha: string}|null null when Git did not answer
     */
    protected function askGit(): ?array
    {
        if (!preg_match('/^([0-9a-f]{7,40}) \(.*, (\d{4}-\d{2}-\d{2})\)$/', trim($this->gitLog()), $matches)) {
            return null;
        }
        return ['date' => $matches[2], 'sha' => $matches[1]];
    }

    /**
     * The last commit as "hash (subject, date)"
     *
     * The --pretty=reference format avoids percent placeholders, which escapeshellarg() turns
     * into spaces on Windows.
     */
    protected function gitLog(): string
    {
        if (!function_exists('shell_exec')) {
            return '';
        }
        $args = ['git', '-C', $this->directory, 'log', '-1', '--pretty=reference'];
        return (string)shell_exec(implode(' ', array_map(escapeshellarg(...), $args)));
    }

    /**
     * Get date and hash of the last commit from the files of the repository
     *
     * @return array{date: string, sha?: string}
     */
    protected function readGit(): array
    {
        $sha = $this->readHead();
        if ($sha === null) {
            return ['date' => 'unknown'];
        }
        return ['date' => $this->readCommitDate($sha) ?? 'unknown', 'sha' => $sha];
    }

    /**
     * The SHA of the current commit
     */
    protected function readHead(): ?string
    {
        $head = $this->readGitFile('HEAD');
        if (!str_starts_with($head, 'ref: ')) {
            return $head === '' ? null : $head;
        }

        // it is something like `ref: refs/heads/master`
        $ref = substr($head, 5);
        $sha = $this->readGitFile($ref);
        if ($sha !== '') {
            return $sha;
        }
        $pattern = '~([[:xdigit:]]+) ' . preg_quote($ref, '~') . '$~m';
        return preg_match($pattern, $this->readGitFile('packed-refs'), $matches) ? $matches[1] : null;
    }

    protected function readCommitDate(string $sha): ?string
    {
        $object = $this->readGitFile('objects/' . substr($sha, 0, 2) . '/' . substr($sha, 2));
        if ($object === '' || !function_exists('zlib_decode')) {
            return null;
        }
        $committer = explode("\n", (string)zlib_decode($object))[3] ?? '';
        $timestamp = (int)(array_slice(explode(' ', $committer), -2, 1)[0] ?? 0);
        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    /**
     * @param string $name relative to the .git directory
     */
    protected function readGitFile(string $name): string
    {
        $file = $this->directory . '.git/' . $name;
        return is_file($file) ? trim((string)file_get_contents($file)) : '';
    }
}
